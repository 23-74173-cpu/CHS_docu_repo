<?php

namespace App\Http\Controllers;

use App\Http\Requests\Guest\ImportGuestRequest;
use App\Services\CommitteeImports;
use App\Services\GuestImports;
use Illuminate\Http\JsonResponse;

class GoogleFormImportController extends Controller
{
    public function __invoke(ImportGuestRequest $request, GuestImports $guestImports, CommitteeImports $committeeImports): JsonResponse
    {
        if (! config('guest_forms.accept_new_intake', false)) {
            return response()->json([
                'message' => 'Anonymous request intake is closed. Please use the authenticated member portal.',
            ], 410);
        }

        $identity = $request->attributes->get('guest_form');

        if (($identity['pipeline'] ?? 'guest') === 'committee') {
            $committeeRequest = $committeeImports->import($request->validated(), $identity);

            return response()->json([
                'reference' => $committeeRequest->reference(),
                'status' => $committeeRequest->status,
                'duplicate' => ! $committeeRequest->wasRecentlyCreated,
            ]);
        }

        $guest = $guestImports->import($request->validated(), $identity);

        return response()->json([
            'reference' => $guest->reference,
            'status' => $guest->status,
            'duplicate' => ! $guest->wasRecentlyCreated,
        ]);
    }
}
