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
        Mail::to($contact->email)->send(new ContactMessage(
            senderName: $data['name'],
            senderEmail: $data['email'],
            subjectLine: $data['subject'],
            messageBody: $data['message'],
            recipientName: $contact->name,
        ));

        return response()->json(['message' => 'Your message was sent.']);
    }
}
