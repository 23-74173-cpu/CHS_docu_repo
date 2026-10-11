<?php

namespace App\Http\Controllers;

use App\Services\UimContent;

class LandingController extends Controller
{
    public function index()
    {
        return view('uim-alternative', [
            'uim' => $this->payload(),
            'showMemberEmails' => false,
            'logoSlides' => $this->logoSlides(),
        ]);
    }

    /**
     * Hero logo carousel slides: visible entries only, in display order.
     * Read from config today so a future CMS can swap the source without
     * touching the carousel component.
     */
    private function logoSlides(): array
    {
        return UimContent::carouselSlides();
    }

    /**
     * Never break the public page: without a database (or before the
     * first publish) the Blade FALLBACK_DATA takes over.
     */
    private function payload(): ?array
    {
        try {
            return UimContent::publishedPayload();
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }
}
