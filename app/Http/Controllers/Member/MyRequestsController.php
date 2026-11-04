<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Http\Requests\Request\ListMyRequests;
use App\Services\CommitteeRegistry;
use App\Services\CommitteeRequests;
use App\Services\MyRequests;
use Illuminate\View\View;

class MyRequestsController extends Controller
{
    public function __invoke(ListMyRequests $request, MyRequests $workspace): View
    {
        $user = $request->user();

        return view('member.my-requests', [
            'requests' => $workspace->paginate($user, $request->validated())->withQueryString(),
            'type' => $request->validated('type') ?: 'all',
            'committeeAbbr' => CommitteeRegistry::abbrMap(),
            'assigneeOptions' => CommitteeRequests::eligibleAssigneesByCommittee($user->committeeKeys()),
            'approverOptions' => CommitteeRequests::eligibleApproversByCommittee($user->committeeKeys()),
        ]);
    }
}
