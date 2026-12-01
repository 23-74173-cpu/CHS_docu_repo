@extends($prefix === 'admin' ? 'layouts.admin' : 'layouts.member')

@section('title', ($request->isOffer() ? 'Document offer ' : 'Document request ').'DR-'.$request->id)

@section('content')
@php
  $req = $request;
  $typeLabel = $req->isOffer() ? 'Document offer' : 'Document request';
  $statusLabel = $req->lifecycleLabel();
  $requester = $req->creator?->name ?? 'Former member';
  $backQuery = collect(request()->query())->except(['origin'])->all();
  $backRoute = $prefix === 'member' && request()->query('origin') === 'my-requests'
      ? 'member.my-requests'
      : $prefix.'.requests';
  $backUrl = route($backRoute, $backQuery);
  $decisionState = $req->isPending() ? 'current' : 'done';
  $receiptState = $req->fulfilled_at ? 'done' : ($req->status === \App\Models\DocumentRequest::STATUS_APPROVED ? 'current' : 'pending');
  $requestSteps = [
      ['label' => $req->isOffer() ? 'Offer sent' : 'Request filed', 'detail' => $req->created_at->format('M j, Y'), 'state' => 'done'],
      ['label' => $req->isOffer() ? 'Offer decision' : 'Committee decision', 'detail' => $req->isPending() ? 'Awaiting decision' : ucfirst($req->status), 'state' => $decisionState],
      ['label' => 'Receipt', 'detail' => $req->fulfilled_at ? 'Confirmed' : ($req->status === \App\Models\DocumentRequest::STATUS_APPROVED ? 'Awaiting confirmation' : 'Not reached'), 'state' => $receiptState],
  ];
@endphp
<div class="request-workspace-page">
  <div class="request-workspace-heading">
    <x-page-header title="{{ $req->subject }}" subtitle="{{ $typeLabel }} · DR-{{ $req->id }} · {{ $requester }}">
      <x-slot:titleAside><x-ui.status-badge :status="$req->status" :label="$statusLabel" /></x-slot:titleAside>
      <x-slot:actions><a class="btn btn-small btn-quiet" href="{{ $backUrl }}"><x-icon name="chevron-left" /> Back to requests</a></x-slot:actions>
    </x-page-header>
  </div>

  <x-request.progress label="Document request progress" :steps="$requestSteps" />

  <div class="request-workspace-layout">
    <main class="request-workspace-main">
      <section class="request-workspace-panel" aria-labelledby="request-summary-heading">
        <div class="request-workspace-section-heading"><div><p class="request-workspace-eyebrow">At a glance</p><h2 id="request-summary-heading">Request overview</h2></div></div>
        <dl class="request-workspace-facts">
          <div><dt>Reference</dt><dd>DR-{{ $req->id }}</dd></div>
          <div><dt>Direction</dt><dd>{{ $committeeAbbr[$req->from_committee_key] ?? strtoupper($req->from_committee_key) }} → {{ $committeeAbbr[$req->to_committee_key] ?? strtoupper($req->to_committee_key) }}</dd></div>
          <div><dt>Requester</dt><dd>{{ $requester }}</dd></div>
          <div><dt>Submitted</dt><dd><time datetime="{{ $req->created_at->toIso8601String() }}">{{ $req->created_at->format('M j, Y') }} · {{ $req->created_at->diffForHumans() }}</time></dd></div>
          @if($req->reference_no)<div><dt>Reference number</dt><dd>{{ $req->reference_no }}</dd></div>@endif
          @if(!$req->isOffer())<div><dt>Requested item</dt><dd>{{ $req->requestedItemLabel() }}</dd></div>@endif
          @if($req->due_at)<div><dt>Needed by</dt><dd>{{ $req->due_at->timezone('Asia/Manila')->format('M j, Y') }} PHT</dd></div>@endif
          @if($req->decided_at)<div><dt>Decision recorded</dt><dd>{{ $req->decider?->name ?? 'Former member' }} · {{ $req->decided_at->diffForHumans() }}</dd></div>@endif
        </dl>
        @if($req->purpose)<div class="request-workspace-description"><h3>Purpose</h3><p>{{ $req->purpose }}</p></div>@endif
        @if($req->response_note)<div class="request-workspace-description"><h3>Response</h3><p>{{ $req->response_note }}</p></div>@endif
      </section>

      @if($req->shares->isNotEmpty())
        <section class="request-workspace-panel" aria-labelledby="request-grants-heading">
          <div class="request-workspace-section-heading"><div><p class="request-workspace-eyebrow">Access</p><h2 id="request-grants-heading">Current access grants</h2></div></div>
          <div class="request-workspace-grants-list">
            @foreach($req->shares as $share)
              <div class="document-share-row"><span>{{ $committeeAbbr[$share->committee_key] ?? strtoupper($share->committee_key) }}</span><span>{{ $share->expires_at ? 'Expires '.$share->expires_at->format('M j, Y') : 'No expiry' }}</span></div>
            @endforeach
          </div>
          <p class="request-workspace-note">Document access is checked separately when a file is opened. Grant metadata alone does not authorize a download.</p>
        </section>
      @endif

      <section class="request-workspace-panel" aria-labelledby="request-history-heading">
        <div class="request-workspace-section-heading"><div><p class="request-workspace-eyebrow">Record</p><h2 id="request-history-heading">Activity history</h2></div></div>
        @if(($req->requestHistory ?? collect())->isNotEmpty())
          <ol class="request-workspace-history">
            @foreach($req->requestHistory as $event)
              <x-ui.history-entry
                :title="str_replace('_', ' ', ucfirst($event->action))"
                :time="$event->created_at->timezone('Asia/Manila')->format('M j, Y g:i A').' PHT'"
                :actor="$event->user?->name ?? 'System'"
                :note="$event->meta['body'] ?? str_replace('_', ' ', $event->action)" />
            @endforeach
          </ol>
        @else
          <x-ui.empty-state icon="history" title="No activity recorded yet." variant="section" size="sm" />
        @endif
      </section>
    </main>

    <aside class="request-workspace-sidebar" aria-label="Request actions">
      <section class="request-workspace-panel request-workspace-actions-panel" aria-labelledby="request-actions-heading">
        <p class="request-workspace-eyebrow">Current status</p>
        <h2 id="request-actions-heading">{{ $statusLabel }}</h2>
        @if($req->isPending() && !$canDecide)
          <p class="request-workspace-note">The receiving committee or an authorized administrator will review this request.</p>
        @elseif(!$req->isPending() && !$req->fulfilled_at && $req->status === \App\Models\DocumentRequest::STATUS_APPROVED)
          <p class="request-workspace-note">Receipt confirmation is separate from approval and delivery.</p>
        @endif
        @include('requests._workspace-actions', ['req' => $req, 'prefix' => $prefix, 'canDecide' => $canDecide, 'approveDocs' => $approveDocs, 'committeeAbbr' => $committeeAbbr])
      </section>
    </aside>
  </div>
</div>
@endsection
