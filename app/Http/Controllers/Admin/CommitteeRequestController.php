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
    public function index(Request $request): View
    {
        $this->authorize('viewAny', CommitteeRequest::class);

        $requests = CommitteeRequest::query()
            ->with(['creator', 'decider', 'activities.user'])
            ->when($request->filled('committee'), fn ($query) => $query->where('committee_key', $request->query('committee')))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.committee-requests', [
            'requests' => $requests,
            'committees' => UimContent::knownCommitteeIds(),
        ]);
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
