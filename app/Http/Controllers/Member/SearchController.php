<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Services\CommitteeContext;
use App\Services\CommitteeRegistry;
use App\Services\UnifiedSearch;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $activeCommittee = CommitteeContext::current($request, $user);
        $query = trim((string) $request->query('q', ''));
        $type = (string) $request->query('type', 'all');
        $results = UnifiedSearch::run($user, $activeCommittee, $query, $type);

        return view('member.search', [
            'results' => $results,
            'query' => $query,
            'type' => $results['type'],
            'activeCommittee' => $activeCommittee,
            'activeCommitteeName' => $activeCommittee !== null
                ? (CommitteeRegistry::all()[$activeCommittee]['name'] ?? strtoupper($activeCommittee))
                : 'No committee selected',
        ]);
    }
}
