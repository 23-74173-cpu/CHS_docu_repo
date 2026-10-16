@php
  $abbr = $committeeAbbr[$req->committee_key] ?? strtoupper($req->committee_key);
  $modalId = 'committee-request-'.$prefix.'-'.$req->id;
  $statusLabel = $req->isPending() ? $req->stageLabel() : ($req->completed_at ? 'Completed' : ucfirst($req->status));
@endphp
<article class="document-card request-card cr-card" data-request-card="{{ $modalId }}">
  <div class="cr-card-top"><span class="cr-reference">{{ $req->reference() }} · {{ $abbr }}</span><span class="request-status is-{{ $req->status }}">{{ $statusLabel }}</span></div>
  <h2 class="document-title"><button type="button" class="cr-card-title" data-open-modal="{{ $modalId }}" aria-haspopup="dialog">{{ $req->subject }}</button></h2>
  <div class="document-labels"><span class="document-status">{{ ucfirst($req->kind) }} request</span>@if($req->source === \App\Models\CommitteeRequest::SOURCE_IMPORTED)<span class="document-status">Imported submission</span>@endif @if($req->isOverdue())<span class="request-overdue">Overdue</span>@endif</div>
  <p class="cr-card-requester">{{ $req->creator?->name ?? $req->requester_name ?? 'Former member' }}</p>
  <div class="cr-card-bottom"><time datetime="{{ $req->created_at->toIso8601String() }}">{{ $req->created_at->timezone(config('app.timezone'))->format('M j, Y') }}</time><button type="button" class="btn btn-outline" data-open-modal="{{ $modalId }}" aria-haspopup="dialog" aria-label="View details for {{ $req->reference() }}">View details <span aria-hidden="true">↗</span></button></div>
</article>
@include('committee-requests._details')
