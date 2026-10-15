<x-mail::message>
# Your request document is available

Reference: {{ $reference }}

This private link expires and allows at most {{ $downloadLimit }} downloads.
It grants access only to this request's selected document. Do not forward it.

<x-mail::button :url="$downloadUrl">Download document</x-mail::button>

If you did not submit this request, do not use this link; contact the council.
</x-mail::message>
