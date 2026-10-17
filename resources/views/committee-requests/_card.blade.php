@php
  $abbr = $committeeAbbr[$req->committee_key] ?? strtoupper($req->committee_key);
  $modalId = 'committee-request-'.$prefix.'-'.$req->id;
  $statusLabel = $req->isPending() ? $req->stageLabel() : ($req->completed_at ? 'Completed' : ucfirst($req->status));
  $requester = $req->creator?->name ?? $req->requester_name ?? 'Former member';
@endphp
<article class="document-card cr-card" data-request-card="{{ $modalId }}">
  <div class="document-file" aria-hidden="true">
    <x-icon name="inbox" />
    <span>{{ $abbr }}</span>
  </div>

  <div class="document-summary">
    <p class="cr-reference">{{ $req->reference() }}</p>
    <h2 class="document-title"><button type="button" class="cr-card-title" data-open-modal="{{ $modalId }}" aria-haspopup="dialog">{{ $req->subject }}</button></h2>
    <div class="document-labels">
      <span class="document-committee">{{ $abbr }}</span>
      <span class="request-status is-{{ $req->status }}">{{ $statusLabel }}</span>
      <span class="document-status">{{ ucfirst($req->kind) }} request</span>
      @if($req->source === \App\Models\CommitteeRequest::SOURCE_IMPORTED)<span class="document-status">Imported submission</span>@endif
      @if($req->isOverdue())<span class="request-overdue">Overdue</span>@endif
    </div>
  </div>

  <dl class="document-meta">
    <div class="document-uploader">
      <dt>Requester</dt>
      <dd>@if($req->creator)<x-avatar :user="$req->creator" size="sm" />@endif<span>{{ $requester }}</span></dd>
    </div>
    <div><dt>Submitted</dt><dd><time datetime="{{ $req->created_at->toIso8601String() }}">{{ $req->created_at->diffForHumans() }}</time></dd></div>
    <div><dt>Due</dt><dd>{{ $req->due_at ? $req->due_at->timezone(config('app.timezone'))->format('M j, Y') : 'No deadline' }}</dd></div>
  </dl>

  <div class="document-actions">
    <button type="button" class="btn btn-small btn-primary" data-open-modal="{{ $modalId }}" aria-haspopup="dialog" aria-label="View details for {{ $req->reference() }}"><x-icon name="preview" />View details</button>
  </div>
</article>
@include('committee-requests._details')
