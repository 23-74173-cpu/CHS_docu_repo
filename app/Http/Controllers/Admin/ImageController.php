<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteContent;
use App\Services\PortraitCrop;
use App\Services\UimContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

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
                $old = $this->writeSlot($key, $segments, $crop['path'], $request);
                $cleanupPending = ! $this->cleanupOldMedia($old);

                return back()->with('status', 'Portrait cropped to 3:4 and saved to the draft. Publish separately to update the live site.'.($cleanupPending ? ' The previous file could not be cleaned up; do not repeat this upload.' : ''));
            }
        }

        $stored = $request->file('image')->store(UimContent::IMAGE_DIR, 'public');
        $publicPath = Storage::disk('public')->url($stored);

        $old = $this->writeSlot($key, $segments, $publicPath, $request);
        $cleanupPending = ! $this->cleanupOldMedia($old);

        return back()->with('status', 'Image uploaded to the draft. Publish separately to update the live site.'.($cleanupPending ? ' The previous file could not be cleaned up; do not repeat this upload.' : ''));
    }

    /**
     * Write an upload into the draft. An unknown member slot (portrait for
     * member details that were never saved) returns to the form with a
     * validation error instead of a 500.
     */
    private function writeSlot(string $key, array $segments, ?string $path, Request $request): string
    {
        try {
            return UimContent::writeSlotPath($key, $segments, $path, $request->user());
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['image' => 'Save the member details first, then upload the portrait.']);
        }
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->authorize('manage', SiteContent::class);

        $data = $request->validate(['slot' => ['required', 'string', 'max:120']]);
        $resolved = UimContent::resolveSlot($data['slot']);
        abort_if(! $resolved, 422, 'Unknown image slot.');

        [$key, $segments] = $resolved;
        $old = UimContent::writeSlotPath($key, $segments, '', $request->user());
        $cleanupPending = ! $this->cleanupOldMedia($old);

        return back()->with('status', 'Image removed from the draft. Publish separately to update the live site.'.($cleanupPending ? ' The previous file could not be cleaned up; do not repeat this change.' : ''));
    }

    private function cleanupOldMedia(?string $path): bool
    {
        try {
            UimContent::deleteStoredFile($path);

            return true;
        } catch (\Throwable $exception) {
            report($exception);

            return false;
        }
    }
}
