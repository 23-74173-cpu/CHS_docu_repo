<?php

namespace App\Http\Controllers;

use App\Http\Requests\Guest\SaveRosterEntryRequest;
use App\Models\CouncilRosterEntry;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CouncilRosterController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('manageMembers', User::class);

        $committees = (array) config('committees.operational', []);
        $search = $request->query('q');
        $search = is_string($search) ? str_replace(['%', '_'], '', trim($search)) : '';
        $committee = $request->query('committee');
        $status = $request->query('status');

        $entries = CouncilRosterEntry::query()
            ->when($search !== '', fn ($query) => $query->where(function ($matches) use ($search): void {
                $term = '%'.$search.'%';
                $matches->where('name', 'like', $term)->orWhere('email', 'like', $term);
            }))
            ->when(is_string($committee) && $committee !== '', fn ($query) => $query->whereIn(
                'committee_key',
                array_key_exists($committee, $committees) ? [$committee] : [],
            ))
            ->when(in_array($status, ['active', 'inactive'], true), fn ($query) => $query->where('active', $status === 'active'))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('guest-requests.roster', [
            'entries' => $entries,
            'committees' => $committees,
        ]);
    }

    public function store(SaveRosterEntryRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['email'] = strtolower(trim($data['email']));
        CouncilRosterEntry::updateOrCreate(
            ['email' => $data['email'], 'committee_key' => $data['committee_key']], $data,
        );

        $filters = [];
        foreach (['q', 'committee', 'status'] as $key) {
            $value = $request->query($key);
            if (is_string($value) && $value !== '') {
                $filters[$key] = $value;
            }
        }

        return redirect()->route('council-roster.index', $filters)->with('status', 'Council roster entry saved.');
    }
}
