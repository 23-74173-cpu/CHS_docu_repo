<?php

namespace App\Http\Controllers;

use App\Http\Requests\Guest\SaveRosterEntryRequest;
use App\Models\CouncilRosterEntry;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CouncilRosterController extends Controller
{
    public function index(): View
    {
        $this->authorize('manageMembers', User::class);

        return view('guest-requests.roster', ['entries' => CouncilRosterEntry::orderBy('name')->paginate(25)]);
    }

    public function store(SaveRosterEntryRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['email'] = strtolower(trim($data['email']));
        CouncilRosterEntry::updateOrCreate(
            ['email' => $data['email'], 'committee_key' => $data['committee_key']], $data,
        );

        return back()->with('status', 'Council roster entry saved.');
    }
}
