<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactMessageRequest;
use App\Mail\ContactMessage;
use App\Models\CouncilContact;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Mail;

class ContactController extends Controller
{
    public function store(ContactMessageRequest $request): JsonResponse
    {
        $contact = CouncilContact::query()->findOrFail($request->integer('recipient_id'));
        if (! $contact->isContactable()) {
            return response()->json(['message' => 'This contact address still needs verification.'], 422);
        }

        $data = $request->validated();
        // Queue the message so a slow or unreachable SMTP server never holds
        // the request worker open or turns delivery into a 500. Delivery
        // failures are captured by the queue's failed-job handling and logged
        // rather than surfaced to the visitor.
        Mail::to($contact->email)->queue(new ContactMessage(
            senderName: $data['name'],
            senderEmail: $data['email'],
            subjectLine: $data['subject'],
            messageBody: $data['message'],
            recipientName: $contact->name,
        ));

        return response()->json([
            'message' => 'Your message is queued for delivery to the council. Queuing is not a guarantee of delivery or a reply.',
        ]);
    }
}
