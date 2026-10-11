<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Services\CommitteeContext;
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
        }

        $recentDocuments = collect();
        $sharedDocuments = collect();
        $ownedCount = 0;
        $sharedCount = 0;
        $myUploads = 0;
        try {
            $ownedQuery = Document::visibleTo($user)
                ->where('committee_key', $activeCommitteeKey);
            $ownedStats = (clone $ownedQuery)
                ->selectRaw('COUNT(*) as total, SUM(CASE WHEN uploaded_by = ? THEN 1 ELSE 0 END) as uploads', [$user->id])
                ->first();
            $ownedCount = (int) ($ownedStats?->total ?? 0);
            $myUploads = (int) ($ownedStats?->uploads ?? 0);
            $recentDocuments = (clone $ownedQuery)
                ->with('uploader')
                ->orderByDesc('created_at')
                ->limit(5)
                ->get();
            $sharedQuery = Document::visibleTo($user)
                ->where('committee_key', '!=', $activeCommitteeKey)
                ->whereHas('shares', fn ($s) => $s->where('committee_key', $activeCommitteeKey));
            $sharedCount = (clone $sharedQuery)->count();
            $sharedDocuments = $sharedQuery->orderByDesc('created_at')->limit(5)->get();
        } catch (\Throwable) {
            // Documents tables may not be migrated yet; dashboard still renders.
        }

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
            'recentDocuments' => $recentDocuments,
            'sharedDocuments' => $sharedDocuments,
            'ownedCount' => $ownedCount,
            'sharedCount' => $sharedCount,
            'myUploads' => $myUploads,
            'councilEmail' => $councilEmail ?? 'conahssc.nasugbu@g.batstate-u.edu.ph',
        ]);
    }
}
