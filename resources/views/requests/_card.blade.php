@php
  $from = $committeeAbbr[$req->from_committee_key] ?? strtoupper($req->from_committee_key);
  $to = $committeeAbbr[$req->to_committee_key] ?? strtoupper($req->to_committee_key);
  $direction = $from.' → '.$to;
@endphp
<article class="document-card request-card request-workspace-card request-structured-card request-structured-card-dr" aria-labelledby="request-card-DR-{{ $req->id }}">
  <header class="request-card-header">
    <div class="request-card-type"><span class="request-type-icon" aria-hidden="true"><x-icon name="file" /></span>{{ $req->isOffer() ? 'Document offer' : 'Document request' }}</div>
    <div class="request-row-state">
      <span class="cr-reference cr-token">DR-{{ $req->id }}</span>
      <span class="request-card-committee">{{ $direction }}</span>
      <x-ui.status-badge :status="$req->status" :label="$req->lifecycleLabel()" />
      @if($req->isOverdue())<x-ui.status-badge status="overdue" label="Overdue" />@endif
    </div>
  </header>
  <div class="request-row-main">
    <h2 class="document-title request-card-title" id="request-card-DR-{{ $req->id }}">{{ $req->subject }}</h2>
    @if(!$req->isOffer())<p class="request-card-kind">{{ $req->requestedItemLabel() }}</p>@endif
    @if($req->purpose)
      <div class="request-card-description"><span>Description</span><p class="document-description">{{ \Illuminate\Support\Str::limit($req->purpose, 120) }}</p></div>
    @endif

  <dl class="document-meta request-row-meta">
    <div><dt>Requester</dt><dd>{{ $req->creator?->name ?? 'Former member' }}</dd></div>
    <div><dt>Submitted</dt><dd><time datetime="{{ $req->created_at->toIso8601String() }}">{{ $req->created_at->format('M j, Y') }}</time></dd>@if($req->isPending())<span class="cr-subtext">Pending for {{ $req->created_at->diffForHumans(null, true) }}</span>@endif</div>
    @if($req->reference_no)<div><dt>Reference</dt><dd class="cr-token">{{ $req->reference_no }}</dd></div>@endif
  </dl>
  </div>
  <footer class="request-card-footer">
    @if($req->due_at)
      <span class="request-card-note">Requested by {{ $req->due_at->timezone('Asia/Manila')->format('M j, Y') }} PHT</span>
    @endif
    @can('view', $req)
      <x-ui.button size="sm" class="request-card-detail" data-open-modal="reqModal-{{ $req->id }}" aria-haspopup="dialog" aria-label="Open details for DR-{{ $req->id }}">Open details<x-icon name="chevron-right" /></x-ui.button>
    @endcan
  </footer>
</article>
