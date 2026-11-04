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
        $current['display_order'] = (int) ($data['display_order'] ?? $current['display_order'] ?? ($idx + 1));
        $current['form'] = ($current['directory_only'] ?? false) ? null : ($data['form'] ?? null);
        $current['google_form_url'] = ($current['directory_only'] ?? false) ? null : ($data['google_form_url'] ?? null);
        $current['head'] = filled($data['head']['name'] ?? null) || filled($data['head']['position'] ?? null)
            ? [
                'name' => $data['head']['name'] ?? '',
                'position' => $data['head']['position'] ?? '',
                'photo' => $current['head']['photo'] ?? '',
            ]
            : null;
        $existingMembers = collect($current['members'] ?? [])->keyBy(
            fn (array $member): string => UimContent::memberPhotoId($id, $member),
        );
        $members = [];
        $submittedMembers = collect(array_values($data['members'] ?? []))
            ->map(fn (array $member, int $position): array => ['member' => $member, 'position' => $position])
            ->filter(fn (array $entry): bool => filled($entry['member']['name'] ?? null) || filled($entry['member']['position'] ?? null))
            ->sort(function (array $left, array $right): int {
                $rankOrder = (int) $left['member']['rank'] <=> (int) $right['member']['rank'];

                return $rankOrder !== 0 ? $rankOrder : $left['position'] <=> $right['position'];
            })
            ->values();
        foreach ($submittedMembers as $rankIndex => $entry) {
            $m = $entry['member'];

            $memberId = $m['member_id'] ?? bin2hex(random_bytes(8));
            $existing = $existingMembers->get($memberId, []);
            $members[] = [
                'member_id' => $memberId,
                'name' => $m['name'] ?? '',
                'position' => $m['position'] ?? '',
                'rank' => $rankIndex + 1,
                'photo' => $existing['photo'] ?? '',
            ];
        }
        $current['members'] = $members;
        $committees[$idx] = $current;

        UimContent::saveDraft(UimContent::KEY_COMMITTEES, array_values($committees), $request->user());

        return redirect()->route('admin.committees')->with('status', $current['abbr'].' draft updated.');
    }
}
