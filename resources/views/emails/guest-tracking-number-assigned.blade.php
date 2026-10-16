<x-mail::message>
# Your document tracking number

Your CADS document-tracking request has been assigned the following tracking number:

**{{ $trackingNumber }}**

UIM reference: {{ $reference }}

@if($notes)
Secretariat note: {{ $notes }}
@endif

This message contains the tracking number only. It does not grant access to any document.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
