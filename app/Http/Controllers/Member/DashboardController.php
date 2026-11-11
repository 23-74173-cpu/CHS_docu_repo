<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Services\CommitteeContext;
use App\Services\CommitteeRegistry;
use App\Services\CommitteeRequests;
use App\Services\DashboardMetrics;
use App\Services\UimContent;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = request()->user();
        $activeCommitteeKey = CommitteeContext::current(request(), $user);
        $assigned = $activeCommitteeKey !== null;

        $committee = null;
        $fellows = [];
        if ($assigned) {
            try {
                $committees = UimContent::draftOf(UimContent::KEY_COMMITTEES) ?? [];
                $committee = collect($committees)->firstWhere('id', $activeCommitteeKey);
                $fellows = collect($committee['members'] ?? [])->sortBy('rank')->values()->all();
            } catch (\Throwable) {
                $committee = null;
            }

            if ($committee === null && CommitteeRegistry::isKnown($activeCommitteeKey)) {
                $committee = [
                    'id' => $activeCommitteeKey,
                    'abbr' => CommitteeRegistry::abbr($activeCommitteeKey),
                    'name' => CommitteeRegistry::name($activeCommitteeKey),
                    'members' => [],
                ];
            }
        }

        $metrics = DashboardMetrics::member($user, $activeCommitteeKey);

        $hour = (int) now()->hour;
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');

        try {
            $council = UimContent::publishedOf(UimContent::KEY_COUNCIL);
            $councilEmail = is_array($council) ? ($council['email'] ?? null) : null;
        } catch (\Throwable) {
            $councilEmail = null;
        }

        return view('member.dashboard', [
            'member' => $user,
            'assigned' => $assigned,
            'committee' => $committee,
            'activeCommitteeKey' => $activeCommitteeKey,
            'activePosition' => $activeCommitteeKey ? ($user->positionForCommittee($activeCommitteeKey) ?? 'Member') : null,
            'fellows' => $fellows,
            'greeting' => $greeting,
            'firstName' => Str::before($user->name, ' ') ?: $user->name,
            ...$metrics,
            'councilEmail' => $councilEmail ?? 'conahssc.nasugbu@g.batstate-u.edu.ph',
            // The attention list renders committee-requests._details/_actions, which need the
            // same eligible people as the committee requests page.
            'assigneeOptions' => CommitteeRequests::eligibleAssigneesByCommittee($user->committeeKeys()),
            'committeeMemberReviewerOptions' => CommitteeRequests::eligibleCommitteeMemberReviewersByCommittee($user->committeeKeys()),
            'approverOptions' => CommitteeRequests::eligibleApproversByCommittee($user->committeeKeys()),
        ]);
    }
}
