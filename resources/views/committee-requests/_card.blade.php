@php
  $abbr = $committeeAbbr[$req->committee_key] ?? strtoupper($req->committee_key);
  $modalId = 'committee-request-'.$prefix.'-'.$req->id;
  $statusLabel = $req->isPending() ? $req->stageLabel() : ($req->completed_at ? 'Completed' : ucfirst($req->status));
  $requester = $req->creator?->name ?? $req->requester_name ?? 'Former member';
  $waitingOn = match ($req->workflow_stage) {
      \App\Models\CommitteeRequest::STAGE_REVIEW => $req->relationLoaded('assignee') ? $req->assignee?->name : null,
      \App\Models\CommitteeRequest::STAGE_APPROVAL => $req->relationLoaded('approvalAssignee') ? $req->approvalAssignee?->name : null,
      default => null,
  };
  $unassigned = $req->isInStage(\App\Models\CommitteeRequest::STAGE_SUBMITTED) && $req->assigned_to === null;
@endphp
<article class="document-card cr-card is-{{ $req->status }}" data-request-card="{{ $modalId }}">
  <div class="request-row-main">
    <div class="cr-card-eyebrow">
      <span class="cr-reference">{{ $req->reference() }}</span>
      <span class="document-committee">{{ $abbr }}</span>
      <span class="request-kind-label">{{ ucfirst($req->kind) }} request</span>
      @if($req->source === \App\Models\CommitteeRequest::SOURCE_IMPORTED)<span class="imported-submission-tag">Imported</span>@endif
    </div>
    <h2 class="document-title"><button type="button" class="cr-card-title" data-open-modal="{{ $modalId }}" aria-haspopup="dialog" aria-label="View details: {{ $req->subject }}">{{ $req->subject }}</button></h2>
  </div>

  <div class="request-row-state">
    <x-ui.status-badge :status="$req->status" :label="$statusLabel" />
    @if($req->isOverdue())<x-ui.status-badge status="overdue" label="Overdue" />@endif
    @if($unassigned)<span class="request-unassigned"><x-icon name="user-x" />Unassigned</span>@endif
  </div>

  <dl class="document-meta request-row-meta">
    <div class="document-uploader">
      <dt>Requester</dt>
      <dd>@if($req->creator)<x-avatar :user="$req->creator" size="sm" />@endif<span>{{ $requester }}</span></dd>
    </div>
    <div><dt>Submitted</dt><dd><time datetime="{{ $req->created_at->toIso8601String() }}">{{ $req->created_at->diffForHumans() }}</time></dd></div>
    <div><dt>Workflow stage</dt><dd>{{ $req->isPending() ? $req->stageLabel() : ($req->completed_at ? 'Completed' : ucfirst($req->status)) }}</dd></div>
    @if($waitingOn)<div><dt>Waiting on</dt><dd>{{ $waitingOn }}</dd></div>@endif
  </dl>

  <div class="cr-card-foot">
    <span class="cr-card-foot-note">{{ $req->updated_at->diffForHumans() }} · {{ $req->completed_at ? 'Completed' : ($req->isPending() ? 'In workflow' : ucfirst($req->status)) }}</span>
    <button type="button" class="btn btn-small btn-quiet" data-open-modal="{{ $modalId }}" aria-haspopup="dialog">Open details<x-icon name="chevron-right" /></button>
  </div>
</article>
@include('committee-requests._details')
