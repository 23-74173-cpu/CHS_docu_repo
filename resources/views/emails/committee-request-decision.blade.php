<x-mail::message>
# Your request was updated

Reference: {{ $reference }}

@if($status === 'approved')
Your request was approved. The committee will contact you if any follow-up is needed.
@elseif($status === 'declined')
Your request was declined.{{ $notes ? ' Reason: '.$notes : '' }}
@else
Your request was updated.
@endif

Do not reply to this message; contact the council through the public landing page.
</x-mail::message>
