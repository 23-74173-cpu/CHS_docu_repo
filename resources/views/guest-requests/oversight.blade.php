@extends('layouts.admin')
@section('title', 'Legacy request oversight')
@section('content')
<div class="stack ui-stack">
<x-page-header title="Legacy request oversight" subtitle="Read-only queue metadata. Requester details, attachments and delivery links are not available.">
  <x-slot:titleAside><x-request-workflow-help /></x-slot:titleAside>
</x-page-header>
<div class="document-list">
@forelse($requests as $guest)
  <article class="document-card">
  <div class="document-file" aria-hidden="true"><x-icon name="inbox" /><span>{{ strtoupper($guest->committee_key) }}</span></div>
  <div class="document-summary">
    <h2 class="document-title">{{ $guest->reference }}</h2>
    <div class="document-labels"><span class="document-committee">{{ strtoupper($guest->committee_key) }}</span><x-ui.status-badge :status="$guest->status" /></div>
  </div>
  <dl class="document-meta"><div><dt>Submitted</dt><dd>{{ $guest->submitted_at?->timezone('Asia/Manila')->format('M j, Y g:i A') }} PHT</dd></div></dl>
  </article>
@empty
  <x-ui.empty-state icon="inbox" title="No legacy requests" description="Legacy and CADS requests appear here once submitted." />
@endforelse
</div>
{{ $requests->links() }}
</div>
@endsection
