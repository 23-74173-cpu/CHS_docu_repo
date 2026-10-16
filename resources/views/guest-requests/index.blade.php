@extends(auth()->user()->isAdmin() ? 'layouts.admin' : 'layouts.member')
@section('title', 'Guest Requests')
@section('content')
<div class="stack ui-stack">
<x-page-header title="Guest Requests" subtitle="Google Forms / Guest · Private committee queue. Unverified requester email must be confirmed before document delivery." />
<x-ui.filter-card label="Guest request filters" label-id="guest-filter-label">
<form method="GET" action="{{ route('guest-requests.index') }}" class="filter-grid" role="search" aria-labelledby="guest-filter-label">
<div class="field span-2"><label for="guest-reference">UIM reference or tracking number</label><span class="search-wrap"><x-icon name="search" /><input id="guest-reference" type="search" name="q" value="{{ request('q') }}" placeholder="Reference or tracking number" /></span></div>
<div class="field"><label for="guest-status">Status</label><select id="guest-status" name="status"><option value="">All statuses</option>@foreach(['pending_review','pending_approval','approved','corrections_requested','rejected'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>@endforeach</select></div>
<div class="filter-actions">
<a class="btn btn-quiet" href="{{ route('guest-requests.index') }}">Reset</a>
<button class="btn btn-primary" type="submit"><x-icon name="search" />Filter</button>
</div>
</form>
</x-ui.filter-card>
@forelse($requests as $guest)
<x-ui.card :title="$guest->reference">
<div class="ui-toolbar"><span class="badge">{{ strtoupper($guest->committee_key) }}</span><span class="badge">{{ ucfirst(str_replace('_', ' ', $guest->status)) }}</span><span class="badge">{{ $guest->eligibility_status === 'verified' ? 'Verified council member' : ($guest->eligibility_status === 'officer_confirmed' ? 'Officer confirmed' : 'Unverified') }}</span></div>
<p>{{ $guest->requester_name }} · {!! str_replace(['@', '.'], ['@<wbr>', '.<wbr>'], e($guest->requester_email)) !!}</p><p class="muted">{{ $guest->request_type }} · {{ $guest->attachments->count() ? $guest->attachments->count().' '.\Illuminate\Support\Str::plural('attachment', $guest->attachments->count()) : 'No attachments' }} · {{ $guest->source }} · {{ $guest->submitted_at->copy()->timezone('Asia/Manila')->format('M j, Y g:i A') }} PHT</p>
@if($guest->committee_key === 'cads')
<button type="button" class="btn btn-small btn-outline" data-open-modal="guest-request-{{ $guest->id }}">Review details and history</button>
<x-modal id="guest-request-{{ $guest->id }}" title="CADS tracking request {{ $guest->reference }}" wide="true" panel-class="guest-request-modal">
@include('guest-requests._details', ['guest' => $guest, 'approvers' => $approvers, 'documents' => $documents])
<x-slot:footer><button type="button" class="btn btn-outline" data-close-modal>Close details</button></x-slot:footer>
</x-modal>
@else
<details><summary class="btn btn-small btn-outline">Review details and history</summary>
@include('guest-requests._details', ['guest' => $guest, 'approvers' => $approvers, 'documents' => $documents])
</details>
@endif
</x-ui.card>
@empty
<x-ui.empty-state title="No guest requests match these filters.">
<p style="margin-top:.75rem"><a class="btn btn-quiet" href="{{ route('guest-requests.index') }}">Reset filters</a></p>
</x-ui.empty-state>
@endforelse
{{ $requests->links() }}
</div>
@endsection
