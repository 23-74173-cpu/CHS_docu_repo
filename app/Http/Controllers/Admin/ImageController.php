<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteContent;
use App\Services\PortraitCrop;
use App\Services\UimContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ImageController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $this->authorize('manage', SiteContent::class);

        $data = $request->validate([
            'slot' => ['required', 'string', 'max:120'],
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.UimContent::MAX_IMAGE_KB],
        ]);

        $resolved = UimContent::resolveSlot($data['slot']);
        abort_if(! $resolved, 422, 'Unknown image slot.');

        [$key, $segments] = $resolved;

        // People slots are served in fixed 3:4 frames: re-frame the upload
        // at store time (600x800 + 300x400 srcset copy) and keep the
        // original untouched. Without ext-gd the upload stores as-is.
        if (PortraitCrop::isPortraitSlot($data['slot'])) {
            $crop = PortraitCrop::process($request->file('image'), $data['slot']);
            if ($crop !== null) {
                $request->file('image')->store(UimContent::IMAGE_DIR.'/originals', 'public');
                $old = UimContent::writeSlotPath($key, $segments, $crop['path'], $request->user());
                UimContent::deleteStoredFile($old);

                return back()->with('status', 'Portrait cropped to 3:4. Save is already in the draft; Publish to go live.');
            }
        }

        $stored = $request->file('image')->store(UimContent::IMAGE_DIR, 'public');
        $publicPath = Storage::disk('public')->url($stored);

        $old = UimContent::writeSlotPath($key, $segments, $publicPath, $request->user());
        UimContent::deleteStoredFile($old);

        return back()->with('status', 'Image uploaded. Save is already in the draft; Publish to go live.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->authorize('manage', SiteContent::class);

        $data = $request->validate(['slot' => ['required', 'string', 'max:120']]);
        $resolved = UimContent::resolveSlot($data['slot']);
        abort_if(! $resolved, 422, 'Unknown image slot.');

        [$key, $segments] = $resolved;
        $old = UimContent::writeSlotPath($key, $segments, '', $request->user());
        UimContent::deleteStoredFile($old);

        return back()->with('status', 'Image removed from the draft.');
    }
}
