<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteContent;
use App\Services\UimContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublishController extends Controller
{
    /** Admin-only preview: the landing page rendered with draft content. */
    public function preview(Request $request): View
    {
        $this->authorize('manage', SiteContent::class);

        try {
            $uim = UimContent::draftPayload();
        } catch (\Throwable) {
            $uim = null;
        }

        return view('uim-alternative', [
            'uim' => $uim,
            'showMemberEmails' => false,
            'preview' => true,
            'logoSlides' => UimContent::carouselSlides(),
        ]);
    }

    public function publish(Request $request): RedirectResponse
    {
        $this->authorize('manage', SiteContent::class);

        $count = UimContent::publishAll($request->user());

        return back()->with(
            'status',
            $count > 0 ? "Published {$count} section(s). The live site is updated." : 'Nothing to publish. The draft matches the live site.'
        );
    }
}
