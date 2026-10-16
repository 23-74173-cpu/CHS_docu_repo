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
