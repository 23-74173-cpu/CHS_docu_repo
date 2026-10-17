<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateContentRequest;
use App\Models\SiteContent;
use App\Services\UimContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ContentController extends Controller
{
    public function edit(): View
    {
        $this->authorize('manage', SiteContent::class);

        $contentRows = SiteContent::with('publishedBy')
            ->whereIn('key', array_keys(UimContent::keys()))
            ->get()
            ->keyBy('key');
        $changedSections = collect(UimContent::keys())
            ->filter(fn (string $label, string $key): bool => $contentRows->get($key)?->status() !== 'published')
            ->values();
        $lastPublished = $contentRows
            ->filter(fn (SiteContent $row): bool => $row->published_at !== null)
            ->sortByDesc('published_at')
            ->first();

        return view('admin.content', [
            'council' => UimContent::draftOf(UimContent::KEY_COUNCIL),
            'leaders' => UimContent::draftOf(UimContent::KEY_LEADERS),
            'footer' => UimContent::draftOf(UimContent::KEY_FOOTER),
            'navigation' => UimContent::draftOf(UimContent::KEY_NAVIGATION),
            'committees' => UimContent::draftOf(UimContent::KEY_COMMITTEES) ?? [],
            'changedSections' => $changedSections,
            'lastPublished' => $lastPublished,
        ]);
    }

    public function update(UpdateContentRequest $request): RedirectResponse
    {
        $this->authorize('manage', SiteContent::class);

        $data = $request->validated();
        $user = $request->user();

        // Image slots (council logo, hero background, leader portraits) are
        // written directly to the draft by the image endpoints and are not
        // part of the text form: carry them over so Save draft never wipes
        // an uploaded image. Validation rules are intentionally untouched.
        $council = $data['council'];
        $existingCouncil = UimContent::draftOf(UimContent::KEY_COUNCIL);
        if (is_array($existingCouncil)) {
            foreach (['logo', 'heroBackground'] as $imageKey) {
                if (! array_key_exists($imageKey, $council) && array_key_exists($imageKey, $existingCouncil)) {
                    $council[$imageKey] = $existingCouncil[$imageKey];
                }
            }
        }
        $existingPhotos = [];
        $existingLeaders = UimContent::draftOf(UimContent::KEY_LEADERS);
        if (is_array($existingLeaders)) {
            foreach (array_values($existingLeaders) as $i => $leader) {
                $existingPhotos[$i] = is_array($leader) ? ($leader['photo'] ?? '') : '';
            }
        }
        $leaders = array_values($data['leaders']);
        foreach ($leaders as $i => $leader) {
            if (! isset($leader['photo']) && array_key_exists($i, $existingPhotos)) {
                $leaders[$i]['photo'] = $existingPhotos[$i];
            }
        }

        UimContent::saveDraft(UimContent::KEY_COUNCIL, $council, $user);
        UimContent::saveDraft(UimContent::KEY_LEADERS, $leaders, $user);
        UimContent::saveDraft(UimContent::KEY_FOOTER, $data['footer'], $user);
        UimContent::saveDraft(UimContent::KEY_NAVIGATION, array_values($data['navigation']), $user);

        return back()->with('status', 'Draft saved. Review it with Preview, then Publish to go live.');
    }
}
