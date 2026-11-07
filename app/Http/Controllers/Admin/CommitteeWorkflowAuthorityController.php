<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CommitteeWorkflowAuthorityRequest;
use App\Models\CommitteeRequest;
use App\Models\CommitteeWorkflowAuthority;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use App\Services\CommitteeRegistry;
use App\Services\CommitteeWorkflowAuthorities;
use App\Services\ProtectedAccessChanges;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CommitteeWorkflowAuthorityController extends Controller
{
    public function index(): View
    {
        $this->authorize('manageWorkflowAuthorities', User::class);

        $committees = collect(CommitteeWorkflowAuthorities::committees())
            ->mapWithKeys(function (string $committeeKey): array {
                $pendingCounts = CommitteeRequest::query()
                    ->where('committee_key', $committeeKey)
                    ->where('status', CommitteeRequest::STATUS_PENDING)
                    ->select('workflow_stage', DB::raw('COUNT(*) as total'))
                    ->groupBy('workflow_stage')
                    ->pluck('total', 'workflow_stage');

                $reviewAuthorities = CommitteeWorkflowAuthorities::activeAuthorities($committeeKey, CommitteeWorkflowAuthority::STAGE_REVIEW);
                $approvalAuthorities = CommitteeWorkflowAuthorities::activeAuthorities($committeeKey, CommitteeWorkflowAuthority::STAGE_APPROVAL);

                return [$committeeKey => [
                    'key' => $committeeKey,
                    'abbr' => CommitteeRegistry::abbr($committeeKey),
                    'name' => CommitteeRegistry::name($committeeKey),
                    'label' => CommitteeRegistry::label($committeeKey),
                    'demo' => CommitteeRegistry::isDemo($committeeKey),
                    'slot' => CommitteeRegistry::slot($committeeKey),
                    'directoryId' => CommitteeRegistry::directoryId($committeeKey),
                    'submissionEnabled' => CommitteeRegistry::submissionEnabled($committeeKey),
                    'reviewers' => CommitteeWorkflowAuthorities::eligibleUsers($committeeKey, 'Project Head'),
                    'approvers' => CommitteeWorkflowAuthorities::eligibleUsers($committeeKey, 'Facilitating Officer'),
                    'reviewAuthorities' => $reviewAuthorities,
                    'approvalAuthorities' => $approvalAuthorities,
                    'rosterCount' => UserCommitteeAssignment::query()
                        ->active()
                        ->where('committee_key', $committeeKey)
                        ->count(),
                    'pending' => [
                        'submitted' => (int) ($pendingCounts['submitted'] ?? 0),
                        'draft' => (int) ($pendingCounts['draft'] ?? 0),
                        'review' => (int) ($pendingCounts['review'] ?? 0),
                        'committee_review' => (int) ($pendingCounts['committee_review'] ?? 0),
                        'approval' => (int) ($pendingCounts['approval'] ?? 0),
                    ],
                    'configured' => CommitteeWorkflowAuthorities::hasConfiguredAuthorities($committeeKey),
                ]];
            });

        return view('admin.committee-workflow-authorities', compact('committees'));
    }

    public function update(CommitteeWorkflowAuthorityRequest $request): RedirectResponse
    {
        $this->authorize('manageWorkflowAuthorities', User::class);

        app(ProtectedAccessChanges::class)->authorities(
            $request,
            (string) $request->validated('committee_key'),
            $request->validated('reviewer_ids'),
            $request->validated('approver_ids'),
        );

        return redirect()->route('admin.committee-workflow-authorities')
            ->with('status', 'Workflow authority configuration saved.');
    }
}
