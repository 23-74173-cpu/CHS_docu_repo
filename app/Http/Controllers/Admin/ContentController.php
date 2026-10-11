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

        return view('admin.content', [
            'council' => UimContent::draftOf(UimContent::KEY_COUNCIL),
            'leaders' => UimContent::draftOf(UimContent::KEY_LEADERS),
            'footer' => UimContent::draftOf(UimContent::KEY_FOOTER),
            'navigation' => UimContent::draftOf(UimContent::KEY_NAVIGATION),
            'committees' => UimContent::draftOf(UimContent::KEY_COMMITTEES) ?? [],
        ]);
    }

    public function update(UpdateContentRequest $request): RedirectResponse
    {
        $this->authorize('manage', SiteContent::class);

        $data = $request->validated();
        $user = $request->user();

        UimContent::saveDraft(UimContent::KEY_COUNCIL, $data['council'], $user);
        UimContent::saveDraft(UimContent::KEY_LEADERS, array_values($data['leaders']), $user);
        UimContent::saveDraft(UimContent::KEY_FOOTER, $data['footer'], $user);
        UimContent::saveDraft(UimContent::KEY_NAVIGATION, array_values($data['navigation']), $user);

        return back()->with('status', 'Draft saved. Review it with Preview, then Publish to go live.');
    }
}
