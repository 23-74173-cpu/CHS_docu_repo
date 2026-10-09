<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Services\UimContent;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = request()->user();

        $committee = null;
        $fellows = [];
        if ($user->committee_key) {
            try {
                $committees = UimContent::draftOf(UimContent::KEY_COMMITTEES) ?? [];
                $committee = collect($committees)->firstWhere('id', $user->committee_key);
                $fellows = $committee['members'] ?? [];
            } catch (\Throwable) {
                $committee = null;
            }
        }

        $recentDocuments = [];
        $sharedCount = 0;
        try {
            $recentDocuments = Document::visibleTo($user)
                ->where('committee_key', $user->committee_key)
                ->orderByDesc('created_at')
                ->limit(5)
                ->get();
            $sharedCount = Document::visibleTo($user)
                ->where('committee_key', '!=', $user->committee_key)
                ->whereHas('shares', fn ($s) => $s->where('committee_key', $user->committee_key))
                ->count();
        } catch (\Throwable) {
            // Documents tables may not be migrated yet; dashboard still renders.
        }

        return view('member.dashboard', [
            'member' => $user,
            'committee' => $committee,
            'fellows' => $fellows,
            'recentDocuments' => $recentDocuments,
            'sharedCount' => $sharedCount,
        ]);
    }
}
