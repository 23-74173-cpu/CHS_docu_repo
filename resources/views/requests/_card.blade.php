@php
  $from = $committeeAbbr[$req->from_committee_key] ?? strtoupper($req->from_committee_key);
  $to = $committeeAbbr[$req->to_committee_key] ?? strtoupper($req->to_committee_key);
  $direction = $from.' → '.$to;
  $otherSide = $tab === 'incoming' ? $from : ($tab === 'outgoing' ? $to : $direction);
  $canCancel = auth()->user()->can('cancel', $req);
@endphp
<article class="document-card request-card">
  <div class="document-file" aria-hidden="true">
    <x-icon name="inbox" />
    <span>{{ $req->isOffer() ? 'OFFER' : 'REQ' }}</span>
  </div>

  <div class="document-summary">
    <p class="cr-reference">DR-{{ $req->id }}</p>
    <h2 class="document-title">{{ $req->subject }}</h2>
    @if($req->purpose)
      <p class="document-description">{{ \Illuminate\Support\Str::limit($req->purpose, 120) }}</p>
    @endif
    <div class="document-labels">
      <span class="document-committee">{{ $otherSide }}</span>
      @if($req->reference_no)<span class="document-status">Ref {{ $req->reference_no }}</span>@endif
      @if(!$req->isOffer())<span class="document-status">{{ $req->requestedItemLabel() }}</span>@endif
    </div>
  </div>

  <x-ui.status-badge :status="$req->status" :label="$req->lifecycleLabel()" />
  @if($req->isOverdue())<x-ui.status-badge status="overdue" label="Overdue" />@endif

  <dl class="document-meta">
    <div><dt>Requester</dt><dd>{{ $req->creator?->name ?? 'Former member' }}</dd></div>
    <div><dt>Submitted</dt><dd>{{ $req->created_at->diffForHumans() }}</dd></div>
    <div><dt>Direction</dt><dd>{{ $direction }}</dd></div>
  </dl>

  <div class="document-actions">
    <button type="button" class="btn btn-small btn-quiet" data-open-modal="reqModal-{{ $req->id }}">Details</button>
    @if($canCancel)
      <form method="POST" action="{{ route($prefix.'.requests.cancel', $req) }}"
        data-confirm
        data-confirm-title="Cancel request?"
        data-confirm-message="The request is withdrawn."
        data-confirm-action="Cancel request"
        data-confirm-variant="danger">
        @csrf
        <button class="btn btn-small btn-danger" type="submit">Cancel</button>
      </form>
    @endif
  </div>
</article>
