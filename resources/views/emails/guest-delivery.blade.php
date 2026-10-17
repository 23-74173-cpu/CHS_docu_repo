<x-mail::message>
# Your request document is available

Reference: {{ $reference }}

This private link expires and allows at most {{ $downloadLimit }} downloads.
It grants access only to this request's selected document. Do not forward it.

<x-mail::button :url="$downloadUrl">Download document</x-mail::button>

@if($acknowledgementUrl)
After receiving the document, confirm receipt separately. Sending or downloading does not fulfill your request. This link expires with the delivery link.

<x-mail::button :url="$acknowledgementUrl">Confirm receipt</x-mail::button>
@endif

If you did not submit this request, do not use this link; contact the council.
</x-mail::message>
