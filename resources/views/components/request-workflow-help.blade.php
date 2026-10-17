<p class="muted">
<a href="{{ route(auth()->user()->isAdmin() ? 'admin.requests' : 'member.requests') }}">Document requests</a> ask for private document access.
<a href="{{ route(auth()->user()->isAdmin() ? 'admin.committee-requests' : 'member.committee-requests') }}">Committee requests</a> handle funds, assistance and tracking approval.
@can('viewAny', \App\Models\GuestRequest::class)
<a href="{{ route('guest-requests.index') }}">Guest requests</a> handle external form submissions and separate recipient confirmation.
@endcan
</p>
