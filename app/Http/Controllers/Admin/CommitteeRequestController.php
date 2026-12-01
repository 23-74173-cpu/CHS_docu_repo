<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CommitteeRequest\LinkDocumentFulfillment;
use App\Http\Requests\CommitteeRequest\UpdateCommitteeRequestDraft;
use App\Models\CommitteeRequest;
use App\Services\CommitteeRegistry;
use App\Services\CommitteeRequestFiles;
use App\Services\CommitteeRequests;
use App\Services\UimContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class CommitteeRequestController extends Controller
{
    public function index(Request $request): View|string
    {
        $this->authorize('viewAny', CommitteeRequest::class);

        $filters = $request->validate([
            'date_from' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:date_to'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ]);

        $statuses = [CommitteeRequest::STATUS_PENDING, CommitteeRequest::STATUS_APPROVED, CommitteeRequest::STATUS_DECLINED, CommitteeRequest::STATUS_CANCELLED];

        $requests = CommitteeRequest::visibleTo($request->user())
            ->with(['creator', 'decider', 'assignee', 'reviewedBy', 'approvalAssignee', 'approvalReassignedBy', 'activities.user', 'documentFulfillment' => fn ($query) => $query->visibleTo($request->user())])
            ->when($request->filled('committee'), fn ($query) => $query->where('committee_key', $request->query('committee')))
            ->when($request->filled('status') && in_array($request->query('status'), $statuses, true), fn ($query) => $query->where('status', $request->query('status')))
            ->when($request->filled('q'), function ($query) use ($request) {
                $q = '%'.str_replace(['%', '_'], '', (string) $request->query('q')).'%';
                $query->where('subject', 'like', $q);
            })
            ->when(! empty($filters['date_from']), fn ($query) => $query->whereDate('created_at', '>=', $filters['date_from']))
            ->when(! empty($filters['date_to']), fn ($query) => $query->whereDate('created_at', '<=', $filters['date_to']))
            ->when($request->boolean('overdue'), fn ($query) => $query->overdue())
            ->when($request->query('assigned') === 'me', fn ($query) => $query
                ->where('assigned_to', $request->user()->id)
                ->where(fn ($open) => $open
                    ->where('status', CommitteeRequest::STATUS_PENDING)
                    ->orWhere(fn ($approved) => $approved->where('status', CommitteeRequest::STATUS_APPROVED)->whereNull('completed_at'))))
            ->when($request->query('assigned') === 'none', fn ($query) => $query
                ->whereNull('assigned_to')
                ->where('status', CommitteeRequest::STATUS_PENDING))
            ->orderBy(...$this->sortOrder($request))
            ->paginate(20)
            ->withQueryString();

        return view('admin.committee-requests', [
            'requests' => $requests,
            'statuses' => $statuses,
            'committees' => UimContent::knownCommitteeIds(),
            'committeeAbbr' => $this->committeeAbbr(),
            'assigneeOptions' => CommitteeRequests::eligibleAssigneesByCommittee(UimContent::knownCommitteeIds()),
            'committeeMemberReviewerOptions' => CommitteeRequests::eligibleCommitteeMemberReviewersByCommittee(UimContent::knownCommitteeIds()),
            'approverOptions' => CommitteeRequests::eligibleApproversByCommittee(UimContent::knownCommitteeIds()),
        ])->fragmentIf($request->hasHeader('X-UIM-Fragment'), 'committee-request-results');
    }

    /** Allowlisted listing sort (column + direction only, default newest first). */
    private function sortOrder(Request $request): array
    {
        $columns = ['date' => 'created_at', 'created_at' => 'created_at', 'subject' => 'subject'];
        $column = $columns[$request->query('sort', 'created_at')] ?? 'created_at';
        $direction = strtolower((string) $request->query('dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        return [$column, $direction];
    }

    protected function committeeAbbr(): array
    {
        return CommitteeRegistry::abbrMap();
    }

    public function show(CommitteeRequest $committeeRequest): View
    {
        $this->authorize('view', $committeeRequest);

        return view('admin.committee-requests.show', [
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
            'assigneeOptions' => CommitteeRequests::eligibleAssigneesByCommittee(UimContent::knownCommitteeIds()),
            'committeeMemberReviewerOptions' => CommitteeRequests::eligibleCommitteeMemberReviewersByCommittee(UimContent::knownCommitteeIds()),
            'approverOptions' => CommitteeRequests::eligibleApproversByCommittee(UimContent::knownCommitteeIds()),
        ]);
    }

    public function decide(Request $request, CommitteeRequest $committeeRequest): RedirectResponse
    {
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

    public function claim(Request $request, CommitteeRequest $committeeRequest): RedirectResponse
    {
        $this->authorize('startReview', $committeeRequest);
        CommitteeRequests::claimReview($committeeRequest, $request->user());

        return back()->with('status', 'Submission claimed for review.');
    }

    public function completeReview(Request $request, CommitteeRequest $committeeRequest): RedirectResponse
    {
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

    public function override(Request $request, CommitteeRequest $committeeRequest): RedirectResponse
    {
        $this->authorize('emergencyOverride', $committeeRequest);
        $data = $request->validate([
            'status' => ['required', 'in:approved,declined'],
            'reason' => ['required', 'string', 'min:10', 'max:5000'],
            'confirmed' => ['accepted'],
        ]);

        CommitteeRequests::emergencyOverride(
            $committeeRequest,
            $request->user(),
            $data['status'],
            $data['reason'],
            true,
        );

        return back()->with('status', 'Emergency override recorded.');
    }

    public function reassignApproval(Request $request, CommitteeRequest $committeeRequest): RedirectResponse
    {
        $this->authorize('reassignApproval', $committeeRequest);
        $data = $request->validate([
            'approval_assignee_id' => ['required', 'integer'],
            'reason' => ['required', 'string', 'min:10', 'max:5000'],
        ]);

        CommitteeRequests::reassignApprovalAuthority(
            $committeeRequest,
            $request->user(),
            (int) $data['approval_assignee_id'],
            $data['reason'],
        );

        return back()->with('status', 'Final approver reassigned.');
    }

    public function updateRemarks(Request $request, CommitteeRequest $committeeRequest): RedirectResponse
    {
        $this->authorize('updateRemarks', $committeeRequest);
        $data = $request->validate(['secretariat_remarks' => ['nullable', 'string', 'max:5000']]);

        CommitteeRequests::updateSecretariatRemarks(
            $committeeRequest,
            $request->user(),
            $data['secretariat_remarks'] ?? null,
        );

        return back()->with('status', 'Secretariat remarks updated.');
    }

    public function updateAssignment(Request $request, CommitteeRequest $committeeRequest): RedirectResponse
    {
        $this->authorize('assignReviewer', $committeeRequest);
        $data = $request->validate(['assigned_to' => ['nullable', 'integer']]);

        CommitteeRequests::assign($committeeRequest, $request->user(), isset($data['assigned_to']) ? (int) $data['assigned_to'] : null);

        return back()->with('status', 'Request assignment updated.');
    }

    public function updateDeadline(Request $request, CommitteeRequest $committeeRequest): RedirectResponse
    {
        $this->authorize('manageWorkflow', $committeeRequest);
        $data = $request->validate(['due_at' => ['nullable', 'date_format:Y-m-d\\TH:i']]);
        $dueAt = isset($data['due_at'])
            ? Carbon::createFromFormat('Y-m-d\\TH:i', $data['due_at'], config('app.timezone'))
            : null;

        CommitteeRequests::updateDeadline($committeeRequest, $request->user(), $dueAt);

        return back()->with('status', 'Request deadline updated.');
    }

    public function storeComment(Request $request, CommitteeRequest $committeeRequest): RedirectResponse
    {
        $data = $request->validate([
            'kind' => ['required', 'in:comment,clarification'],
            'body' => ['required', 'string', 'max:5000'],
        ]);
        $this->authorize($data['kind'] === 'clarification' ? 'requestClarification' : 'comment', $committeeRequest);

        CommitteeRequests::addComment($committeeRequest, $request->user(), $data['body'], $data['kind']);

        return back()->with('status', $data['kind'] === 'clarification' ? 'Clarification requested.' : 'Comment added.');
    }

    public function complete(Request $request, CommitteeRequest $committeeRequest): RedirectResponse
    {
        $this->authorize('complete', $committeeRequest);
        $data = $request->validate(['resolution_notes' => ['nullable', 'string', 'max:5000']]);

        CommitteeRequests::complete($committeeRequest, $request->user(), $data['resolution_notes'] ?? null);

        return back()->with('status', 'Request marked as completed.');
    }

    public function edit(CommitteeRequest $committeeRequest): View
    {
        $this->authorize('editDraft', $committeeRequest);

        return view('committee-requests.edit', [
            'draft' => $committeeRequest,
            'draftRevision' => CommitteeRequests::draftRevision($committeeRequest),
            'committeeName' => CommitteeRegistry::label($committeeRequest->committee_key),
            'prefix' => 'admin',
        ]);
    }

    public function updateDraft(UpdateCommitteeRequestDraft $request, CommitteeRequest $committeeRequest): RedirectResponse
    {
        try {
            $draft = CommitteeRequests::updateDraft($request->draft(), $request->user(), $request->validated());
        } catch (ConflictHttpException $exception) {
            // Stale or ineligible state: nothing was written. Reopen the current draft.
            return redirect()->route('admin.committee-requests.edit', $committeeRequest)
                ->withErrors(['draft_revision' => $exception->getMessage()])
                ->withInput($request->except(['_token', '_method', 'draft_revision']));
        }

        return redirect()->route('admin.committee-requests.show', $draft)
            ->with('status', 'Draft changes saved. The request has not been submitted.');
    }

    public function linkFulfillment(LinkDocumentFulfillment $request, CommitteeRequest $committeeRequest): RedirectResponse
    {
        $this->authorize('linkFulfillment', $committeeRequest);
        $id = $request->validated('document_request_id');
        CommitteeRequests::linkDocumentFulfillment($committeeRequest, $request->user(), $id === null ? null : (int) $id);

        return back()->with('status', 'Optional document fulfillment link updated.');
    }

    public function download(CommitteeRequest $committeeRequest): StreamedResponse
    {
        $this->authorize('view', $committeeRequest);

        return CommitteeRequestFiles::downloadFirst($committeeRequest);
    }

    public function attachment(Request $request, int $committeeRequest, int $attachment): StreamedResponse
    {
        $submission = CommitteeRequest::visibleTo($request->user())->findOrFail($committeeRequest);
        $this->authorize('view', $submission);

        return CommitteeRequestFiles::response($submission, $attachment, $request->boolean('download'));
    }
}
