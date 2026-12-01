<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Http\Requests\CommitteeRequest\LinkDocumentFulfillment;
use App\Http\Requests\CommitteeRequest\StoreCommitteeRequest;
use App\Http\Requests\CommitteeRequest\UpdateCommitteeRequestDraft;
use App\Models\CommitteeRequest;
use App\Services\CommitteeRegistry;
use App\Services\CommitteeRequestFiles;
use App\Services\CommitteeRequests;
use App\Services\UimContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class CommitteeRequestController extends Controller
{
    public function index(Request $request): View|string
    {
        $user = $request->user();
        $this->authorize('viewAny', CommitteeRequest::class);

        $filters = $request->validate([
            'date_from' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:date_to'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ]);

        $statuses = [CommitteeRequest::STATUS_PENDING, CommitteeRequest::STATUS_APPROVED, CommitteeRequest::STATUS_DECLINED, CommitteeRequest::STATUS_CANCELLED];

        $query = CommitteeRequest::visibleTo($user)->with(['creator', 'decider', 'assignee', 'reviewedBy', 'approvalAssignee', 'approvalReassignedBy', 'activities.user', 'documentFulfillment' => fn ($query) => $query->visibleTo($user)]);

        if (! empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        if ($request->filled('status') && in_array($request->query('status'), $statuses, true)) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('q')) {
            $q = '%'.str_replace(['%', '_'], '', (string) $request->query('q')).'%';
            $query->where('subject', 'like', $q);
        }

        if ($request->boolean('overdue')) {
            $query->overdue();
        }

        if ($request->query('assigned') === 'me') {
            $query->where('assigned_to', $user->id)->where('status', CommitteeRequest::STATUS_PENDING);
        }

        if ($request->query('assigned') === 'none') {
            $query->whereNull('assigned_to')->where('status', CommitteeRequest::STATUS_PENDING);
        }

        $columns = ['date' => 'created_at', 'created_at' => 'created_at', 'subject' => 'subject'];
        $column = $columns[$request->query('sort', 'created_at')] ?? 'created_at';
        $direction = strtolower((string) $request->query('dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        $requests = $query->orderBy($column, $direction)
            ->paginate(12)
            ->withQueryString();

        return view('member.committee-requests', [
            'requests' => $requests,
            'statuses' => $statuses,
            'committeeAbbr' => $this->committeeAbbr(),
            'committeeOptions' => CommitteeRegistry::submissionEntries(),
            'assigneeOptions' => CommitteeRequests::eligibleAssigneesByCommittee($user->committeeKeys()),
            'committeeMemberReviewerOptions' => CommitteeRequests::eligibleCommitteeMemberReviewersByCommittee($user->committeeKeys()),
            'approverOptions' => CommitteeRequests::eligibleApproversByCommittee($user->committeeKeys()),
        ])->fragmentIf($request->hasHeader('X-UIM-Fragment'), 'committee-request-results');
    }

    protected function committeeAbbr(): array
    {
        return CommitteeRegistry::abbrMap();
    }

    public function create(string $committee): View
    {
        $this->authorize('create', CommitteeRequest::class);
        abort_unless(UimContent::isKnownCommitteeKey($committee), 404);
        abort_unless(CommitteeRegistry::submissionEnabled($committee), 404);

        return view('member.committee-request-form', [
            'committee' => $committee,
            'kind' => CommitteeRegistry::kind($committee),
            'committeeName' => CommitteeRegistry::name($committee),
            'committeeAbbr' => CommitteeRegistry::abbr($committee),
            'isDemo' => CommitteeRegistry::isDemo($committee),
            'submissionKey' => (string) Str::uuid(),
        ]);
    }

    public function store(StoreCommitteeRequest $request, string $committee): RedirectResponse
    {
        $this->authorize('create', CommitteeRequest::class);
        abort_unless(UimContent::isKnownCommitteeKey($committee), 404);

        $created = CommitteeRequests::create($request->user(), $request);

        $redirect = redirect()->route('member.committee-requests')->with(
            'status',
            $created->wasRecentlyCreated
                ? ($created->isInStage(CommitteeRequest::STAGE_DRAFT) ? 'Request saved as a draft for Project Head submission.' : 'Request submitted.')
                : 'This request was already saved.'
        );

        // Reopen the saved draft only through the existing list-scoped modal.
        if ($created->isInStage(CommitteeRequest::STAGE_DRAFT)) {
            $redirect->with('open_committee_request', $created->id);
        }

        return $redirect;
    }

    public function show(CommitteeRequest $committeeRequest): View
    {
        $this->authorize('view', $committeeRequest);

        return view('member.committee-requests.show', [
            'committeeRequest' => $committeeRequest->load([
                'creator',
                'assignee',
                'reviewedBy',
                'approvalAssignee',
                'approvalAssignment',
                'approvalReassignedBy',
                'activities.user',
                'documentFulfillment' => fn ($query) => $query->visibleTo(auth()->user()),
            ]),
            'assigneeOptions' => CommitteeRequests::eligibleAssigneesByCommittee(auth()->user()->committeeKeys()),
            'committeeMemberReviewerOptions' => CommitteeRequests::eligibleCommitteeMemberReviewersByCommittee(auth()->user()->committeeKeys()),
            'approverOptions' => CommitteeRequests::eligibleApproversByCommittee(auth()->user()->committeeKeys()),
        ]);
    }

    public function edit(Request $request, int $committeeRequest): View
    {
        $draft = $this->findVisible($request, $committeeRequest);
        $this->authorize('editDraft', $draft);

        return view('committee-requests.edit', [
            'draft' => $draft,
            'draftRevision' => CommitteeRequests::draftRevision($draft),
            'committeeName' => CommitteeRegistry::label($draft->committee_key),
            'prefix' => 'member',
        ]);
    }

    public function updateDraft(UpdateCommitteeRequestDraft $request, int $committeeRequest): RedirectResponse
    {
        try {
            $draft = CommitteeRequests::updateDraft($request->draft(), $request->user(), $request->validated());
        } catch (ConflictHttpException $exception) {
            // Stale or ineligible state: nothing was written. Reopen the current draft.
            return redirect()->route('member.committee-requests.edit', $committeeRequest)
                ->withErrors(['draft_revision' => $exception->getMessage()])
                ->withInput($request->except(['_token', '_method', 'draft_revision']));
        }

        return redirect()->route('member.committee-requests.show', $draft)
            ->with('status', 'Draft changes saved. The request has not been submitted.');
    }

    public function submitForReview(Request $request, int $committeeRequest): RedirectResponse
    {
        $committeeRequest = $this->findVisible($request, $committeeRequest);
        $this->authorize('submitForReview', $committeeRequest);
        $data = $request->validate(['assigned_reviewer_id' => ['required', 'integer']]);

        CommitteeRequests::submitForReview($committeeRequest, $request->user(), (int) $data['assigned_reviewer_id']);

        return back()->with('status', 'Request submitted for Committee Member review.');
    }

    public function decide(Request $request, int $committeeRequest): RedirectResponse
    {
        $committeeRequest = $this->findVisible($request, $committeeRequest);
        $data = $request->validate([
            'status' => ['required', 'in:approved,declined,cancelled'],
            'response_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->authorize(match ($data['status']) {
            'approved' => 'approve',
            'declined' => 'decline',
            default => 'cancel',
        }, $committeeRequest);

        CommitteeRequests::recordStatusChange(
            $committeeRequest,
            $request->user(),
            $data['status'],
            $data['response_note'] ?? null,
        );

        return back()->with('status', 'Request status updated.');
    }

    public function claim(Request $request, int $committeeRequest): RedirectResponse
    {
        $committeeRequest = $this->findVisible($request, $committeeRequest);
        $this->authorize('startReview', $committeeRequest);
        CommitteeRequests::claimReview($committeeRequest, $request->user());

        return back()->with('status', 'Submission claimed for review.');
    }

    public function completeReview(Request $request, int $committeeRequest): RedirectResponse
    {
        $committeeRequest = $this->findVisible($request, $committeeRequest);
        $this->authorize('completeReview', $committeeRequest);
        $data = $request->validate([
            'approval_assignee_id' => ['required', 'integer'],
            'review_note' => ['nullable', 'string', 'max:5000'],
            'recommendation' => ['nullable', 'in:approve,decline'],
        ]);

        CommitteeRequests::completeReview(
            $committeeRequest,
            $request->user(),
            (int) $data['approval_assignee_id'],
            $data['review_note'] ?? null,
            $data['recommendation'] ?? null,
        );

        return back()->with('status', 'Review completed and sent for final approval.');
    }

    public function download(Request $request, int $committeeRequest): StreamedResponse
    {
        $committeeRequest = $this->findVisible($request, $committeeRequest);
        $this->authorize('view', $committeeRequest);

        return CommitteeRequestFiles::downloadFirst($committeeRequest);
    }

    public function attachment(Request $request, int $committeeRequest, int $attachment): StreamedResponse
    {
        $committeeRequest = $this->findVisible($request, $committeeRequest);
        $this->authorize('view', $committeeRequest);

        return CommitteeRequestFiles::response($committeeRequest, $attachment, $request->boolean('download'));
    }

    public function updateRemarks(Request $request, int $committeeRequest): RedirectResponse
    {
        $committeeRequest = $this->findVisible($request, $committeeRequest);
        $this->authorize('updateRemarks', $committeeRequest);
        $data = $request->validate(['secretariat_remarks' => ['nullable', 'string', 'max:5000']]);

        CommitteeRequests::updateSecretariatRemarks(
            $committeeRequest,
            $request->user(),
            $data['secretariat_remarks'] ?? null,
        );

        return back()->with('status', 'Secretariat remarks updated.');
    }

    public function updateAssignment(Request $request, int $committeeRequest): RedirectResponse
    {
        $committeeRequest = $this->findVisible($request, $committeeRequest);
        $this->authorize('assignReviewer', $committeeRequest);
        $data = $request->validate(['assigned_to' => ['nullable', 'integer']]);

        CommitteeRequests::assign($committeeRequest, $request->user(), isset($data['assigned_to']) ? (int) $data['assigned_to'] : null);

        return back()->with('status', 'Request assignment updated.');
    }

    public function updateDeadline(Request $request, int $committeeRequest): RedirectResponse
    {
        $committeeRequest = $this->findVisible($request, $committeeRequest);
        $this->authorize('manageWorkflow', $committeeRequest);
        $data = $request->validate(['due_at' => ['nullable', 'date_format:Y-m-d\\TH:i']]);
        $dueAt = isset($data['due_at'])
            ? Carbon::createFromFormat('Y-m-d\\TH:i', $data['due_at'], config('app.timezone'))
            : null;

        CommitteeRequests::updateDeadline($committeeRequest, $request->user(), $dueAt);

        return back()->with('status', 'Request deadline updated.');
    }

    public function storeComment(Request $request, int $committeeRequest): RedirectResponse
    {
        $committeeRequest = $this->findVisible($request, $committeeRequest);
        $data = $request->validate([
            'kind' => ['required', 'in:comment,clarification'],
            'body' => ['required', 'string', 'max:5000'],
        ]);
        $this->authorize($data['kind'] === 'clarification' ? 'requestClarification' : 'comment', $committeeRequest);

        CommitteeRequests::addComment($committeeRequest, $request->user(), $data['body'], $data['kind']);

        return back()->with('status', $data['kind'] === 'clarification' ? 'Clarification requested.' : 'Comment added.');
    }

    public function complete(Request $request, int $committeeRequest): RedirectResponse
    {
        $committeeRequest = $this->findVisible($request, $committeeRequest);
        $this->authorize('complete', $committeeRequest);
        $data = $request->validate(['resolution_notes' => ['nullable', 'string', 'max:5000']]);

        CommitteeRequests::complete($committeeRequest, $request->user(), $data['resolution_notes'] ?? null);

        return back()->with('status', 'Request marked as completed.');
    }

    private function findVisible(Request $request, int $committeeRequest): CommitteeRequest
    {
        return CommitteeRequest::visibleTo($request->user())->findOrFail($committeeRequest);
    }

    public function linkFulfillment(LinkDocumentFulfillment $request, int $committeeRequest): RedirectResponse
    {
        $operation = $this->findVisible($request, $committeeRequest);
        $id = $request->validated('document_request_id');
        CommitteeRequests::linkDocumentFulfillment($operation, $request->user(), $id === null ? null : (int) $id);

        return back()->with('status', 'Optional document fulfillment link updated.');
    }
}
