<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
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

        return view('member.dashboard', [
            'member' => $user,
            'committee' => $committee,
            'fellows' => $fellows,
        ]);
    }
}
