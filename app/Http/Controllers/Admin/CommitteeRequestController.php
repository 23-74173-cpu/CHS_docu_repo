<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CommitteeRequest;
use App\Services\CommitteeRequests;
use App\Services\UimContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CommitteeRequestController extends Controller
{
    public function index(Request $request): View|string
    {
        $this->authorize('viewAny', CommitteeRequest::class);

        $statuses = [CommitteeRequest::STATUS_PENDING, CommitteeRequest::STATUS_APPROVED, CommitteeRequest::STATUS_DECLINED, CommitteeRequest::STATUS_CANCELLED];

        $requests = CommitteeRequest::query()
            ->with(['creator', 'decider', 'activities.user'])
            ->when($request->filled('committee'), fn ($query) => $query->where('committee_key', $request->query('committee')))
            ->when($request->filled('status') && in_array($request->query('status'), $statuses, true), fn ($query) => $query->where('status', $request->query('status')))
            ->when($request->filled('q'), function ($query) use ($request) {
                $q = '%'.str_replace(['%', '_'], '', (string) $request->query('q')).'%';
                $query->where('subject', 'like', $q);
            })
            ->orderBy(...$this->sortOrder($request))
            ->paginate(20)
            ->withQueryString();

        return view('admin.committee-requests', [
            'requests' => $requests,
            'statuses' => $statuses,
            'committees' => UimContent::knownCommitteeIds(),
            'committeeAbbr' => $this->committeeAbbr(),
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
        return collect(config('committees.operational', []))->mapWithKeys(fn (array $committee, string $key): array => [$key => $committee['abbr']])->all();
    }

    public function decide(Request $request, CommitteeRequest $committeeRequest): RedirectResponse
    {
        $this->authorize('decide', $committeeRequest);
        $data = $request->validate([
            'status' => ['required', 'in:approved,declined,cancelled'],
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
}
