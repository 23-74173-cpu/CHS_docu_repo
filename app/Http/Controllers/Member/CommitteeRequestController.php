<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Http\Requests\CommitteeRequest\StoreCommitteeRequest;
use App\Models\CommitteeRequest;
use App\Services\CommitteeRequests;
use App\Services\UimContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CommitteeRequestController extends Controller
{
    public function index(Request $request): View|string
    {
        $user = $request->user();
        $this->authorize('viewAny', CommitteeRequest::class);

        $statuses = [CommitteeRequest::STATUS_PENDING, CommitteeRequest::STATUS_APPROVED, CommitteeRequest::STATUS_DECLINED, CommitteeRequest::STATUS_CANCELLED];

        $query = CommitteeRequest::visibleTo($user)->with(['creator', 'decider', 'activities.user']);

        if ($request->filled('status') && in_array($request->query('status'), $statuses, true)) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('q')) {
            $q = '%'.str_replace(['%', '_'], '', (string) $request->query('q')).'%';
            $query->where('subject', 'like', $q);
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
        ])->fragmentIf($request->hasHeader('X-UIM-Fragment'), 'committee-request-results');
    }

    protected function committeeAbbr(): array
    {
        return collect(config('committees.operational', []))->mapWithKeys(fn (array $committee, string $key): array => [$key => $committee['abbr']])->all();
    }

    public function create(string $committee): View
    {
        $this->authorize('create', CommitteeRequest::class);
        abort_unless(UimContent::isKnownCommitteeKey($committee), 404);

        return view('member.committee-request-form', [
            'committee' => $committee,
            'kind' => match ($committee) {
                'cfim' => CommitteeRequest::KIND_FUNDS,
                'chear' => CommitteeRequest::KIND_ASSISTANCE,
                'cads' => CommitteeRequest::KIND_TRACKING,
            },
            'submissionKey' => (string) Str::uuid(),
        ]);
    }

    public function store(StoreCommitteeRequest $request, string $committee): RedirectResponse
    {
        $this->authorize('create', CommitteeRequest::class);
        abort_unless(UimContent::isKnownCommitteeKey($committee), 404);

        $created = CommitteeRequests::create($request->user(), $request);

        return redirect()->route('member.committee-requests')->with(
            'status',
            $created->wasRecentlyCreated ? 'Request submitted.' : 'This request was already submitted.'
        );
    }

    public function decide(Request $request, CommitteeRequest $committeeRequest): RedirectResponse
    {
        $this->authorize('decide', $committeeRequest);
        $data = $request->validate([
            'status' => ['required', 'in:approved,declined'],
            'response_note' => ['nullable', 'string', 'max:2000'],
        ]);

        CommitteeRequests::recordStatusChange(
            $committeeRequest,
            $request->user(),
            $data['status'],
            $data['response_note'] ?? null,
        );

        return back()->with('status', 'Request status updated.');
    }

    public function download(CommitteeRequest $committeeRequest): StreamedResponse
    {
        $this->authorize('view', $committeeRequest);
        $attachment = $committeeRequest->payload['attachment'] ?? null;
        abort_unless(is_array($attachment) && isset($attachment['path']), 404);
        abort_unless(Storage::disk('documents')->exists($attachment['path']), 404);

        return Storage::disk('documents')->download(
            $attachment['path'],
            basename((string) ($attachment['name'] ?? 'attachment')),
        );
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
}
