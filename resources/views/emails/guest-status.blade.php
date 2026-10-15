<x-mail::message>
# Your request was updated

Reference: {{ $reference }}

@if($status === 'approved')
Your request was approved. A separate email carries the private download link when the document is ready.
@elseif($status === 'rejected')
Your request was declined.{{ $notes ? ' Reason: '.$notes : '' }}
@elseif($status === 'corrections_requested')
The reviewing committee asked for corrections.{{ $notes ? ' Notes: '.$notes : '' }} Please submit a new request with the corrected details.
@else
Your request was received and is pending review.
@endif

Do not reply to this message; contact the council through the public landing page.
</x-mail::message>
