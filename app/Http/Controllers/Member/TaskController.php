<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Services\ActionCenter;
use App\Services\CommitteeContext;
use App\Services\CommitteeRegistry;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $activeCommittee = CommitteeContext::current($request, $user);

        return view('member.tasks', [
            'tasks' => ActionCenter::for($user, $activeCommittee),
            'activeCommittee' => $activeCommittee,
            'activeCommitteeName' => $activeCommittee !== null
                ? (CommitteeRegistry::all()[$activeCommittee]['name'] ?? strtoupper($activeCommittee))
                : 'No committee selected',
        ]);
    }
}
