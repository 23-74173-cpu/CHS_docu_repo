@php
  $from = $committeeAbbr[$req->from_committee_key] ?? strtoupper($req->from_committee_key);
  $to = $committeeAbbr[$req->to_committee_key] ?? strtoupper($req->to_committee_key);
  $direction = $from.' → '.$to;
  $canCancel = auth()->user()->can('cancel', $req);
@endphp
<article class="document-card request-card">
  <div class="request-row-main">
    <p class="cr-reference">DR-{{ $req->id }}</p>
    <h2 class="document-title"><button type="button" class="request-card-title" data-open-modal="reqModal-{{ $req->id }}" aria-haspopup="dialog" aria-label="View details: {{ $req->subject }}">{{ $req->subject }}</button></h2>
    @if($req->purpose)
      <p class="document-description">{{ \Illuminate\Support\Str::limit($req->purpose, 120) }}</p>
    @endif
    <div class="request-row-labels">
      <span class="request-kind-label">{{ $req->isOffer() ? 'Document offer' : 'Document request' }}</span>
      @if($req->reference_no)<span class="request-kind-label">Ref {{ $req->reference_no }}</span>@endif
      @if(!$req->isOffer())<span class="request-kind-label">{{ $req->requestedItemLabel() }}</span>@endif
    </div>
  </div>

  <div class="request-row-state">
    <x-ui.status-badge :status="$req->status" :label="$req->lifecycleLabel()" />
    @if($req->isOverdue())<x-ui.status-badge status="overdue" label="Overdue" />@endif
  </div>

  <dl class="document-meta request-row-meta">
    <div><dt>Requester</dt><dd>{{ $req->creator?->name ?? 'Former member' }}</dd></div>
    <div><dt>Submitted</dt><dd>{{ $req->created_at->diffForHumans() }}</dd></div>
    <div><dt>Direction</dt><dd>{{ $direction }}</dd></div>
  </dl>

  @if($canCancel)
    <div class="document-actions request-row-actions">
      <form method="POST" action="{{ route($prefix.'.requests.cancel', $req) }}"
        data-confirm
        data-confirm-title="Cancel request?"
        data-confirm-message="The request is withdrawn."
        data-confirm-action="Cancel request"
        data-confirm-variant="danger">
        @csrf
        <button class="btn btn-small btn-danger" type="submit">Cancel</button>
      </form>
    </div>
  @endif
</article>
