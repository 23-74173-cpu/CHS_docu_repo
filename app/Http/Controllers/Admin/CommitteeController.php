<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateCommitteeRequest;
use App\Models\SiteContent;
use App\Services\UimContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CommitteeController extends Controller
{
    public function index(): View
    {
        $this->authorize('manage', SiteContent::class);
        $committees = UimContent::draftOf(UimContent::KEY_COMMITTEES) ?? [];

        return view('admin.committees', ['committees' => $committees]);
    }

    public function edit(string $id): View
    {
        $this->authorize('manage', SiteContent::class);
        $committee = collect(UimContent::draftOf(UimContent::KEY_COMMITTEES) ?? [])->firstWhere('id', $id);
        abort_if(! $committee, 404);

        return view('admin.committee-edit', ['committee' => $committee]);
    }

    public function update(UpdateCommitteeRequest $request, string $id): RedirectResponse
    {
        $this->authorize('manage', SiteContent::class);

        $committees = UimContent::draftOf(UimContent::KEY_COMMITTEES) ?? [];
        $idx = collect($committees)->search(fn ($c) => ($c['id'] ?? null) === $id);
        abort_if($idx === false, 404);

        $data = $request->validated();
        $current = $committees[$idx];

        // Identity and imagery are managed elsewhere; never overwritten here.
        $current['abbr'] = $data['abbr'];
        $current['name'] = $data['name'];
        $current['blurb'] = $data['blurb'] ?? '';
        $current['form'] = $data['form'] ?? null;
        $current['head'] = [
            'name' => $data['head']['name'],
            'position' => $data['head']['position'],
            'photo' => $current['head']['photo'] ?? '',
        ];
        $members = [];
        foreach (array_values($data['members'] ?? []) as $i => $m) {
            $members[] = [
                'name' => $m['name'],
                'position' => $m['position'],
                'rank' => (int) ($m['rank'] ?? 5),
                'photo' => $current['members'][$i]['photo'] ?? '',
            ];
        }
        $current['members'] = $members;
        $committees[$idx] = $current;

        UimContent::saveDraft(UimContent::KEY_COMMITTEES, array_values($committees), $request->user());

        return redirect()->route('admin.committees')->with('status', $current['abbr'].' draft updated.');
    }
}
