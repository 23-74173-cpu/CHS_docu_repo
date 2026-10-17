<x-mail::message>
# Confirm receipt

Reference: {{ $reference }}

If you have received your tracking number, confirm receipt using the separate single-use link below. It expires in 24 hours and does not grant access to files or the request queue.

<x-mail::button :url="$acknowledgementUrl">Confirm receipt</x-mail::button>

If the invitation expired, contact the committee for a replacement. Do not forward this link.
</x-mail::message>
