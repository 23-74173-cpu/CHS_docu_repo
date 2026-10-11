<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Services\CommitteeContext;
use App\Services\UimContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CommitteeContextController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'committee_key' => ['required', 'string', 'in:'.implode(',', UimContent::knownCommitteeIds())],
        ]);

        CommitteeContext::set($request, $request->user(), $data['committee_key']);

        return back()->with('status', 'Active committee switched.');
    }
}
