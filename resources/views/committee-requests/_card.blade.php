@php
  $abbr = $committeeAbbr[$req->committee_key] ?? strtoupper($req->committee_key);
  $modalId = 'committee-request-'.$prefix.'-'.$req->id;
  $showRoute = $prefix === 'admin' ? 'admin.committee-requests.show' : 'member.committee-requests.show';
  $listQuery = collect(request()->query())->except(['page'])->all();
  $showUrl = route($showRoute, $req);
  if (!empty($listQuery)) {
    $showUrl .= '?' . http_build_query($listQuery);
  }
  $statusLabel = $req->isPending() ? $req->stageLabel() : ($req->completed_at ? 'Completed' : ucfirst($req->status));
  $requester = $req->creator?->name ?? $req->requester_name ?? 'Former member';
  $waitingOn = match ($req->workflow_stage) {
      \App\Models\CommitteeRequest::STAGE_REVIEW => $req->relationLoaded('assignee') ? $req->assignee?->name : null,
      \App\Models\CommitteeRequest::STAGE_COMMITTEE_REVIEW => $req->relationLoaded('assignee') ? $req->assignee?->name : null,
      \App\Models\CommitteeRequest::STAGE_APPROVAL => $req->relationLoaded('approvalAssignee') ? $req->approvalAssignee?->name : null,
      \App\Models\CommitteeRequest::STAGE_DRAFT => 'Project Head submission',
      default => null,
  };
  $unassigned = $req->isInStage(\App\Models\CommitteeRequest::STAGE_SUBMITTED) && $req->assigned_to === null;
@endphp
<article class="document-card cr-card request-workspace-card request-structured-card request-structured-card-cr is-{{ $req->status }}" data-request-card="{{ $modalId }}" aria-labelledby="{{ $modalId }}-card-title">
  <header class="request-card-header">
    <div class="request-card-type"><span class="request-type-icon" aria-hidden="true"><x-icon name="committees" /></span>Committee request</div>
    <div class="request-row-state">
      <span class="cr-reference cr-token">{{ $req->reference() }}</span>
      <span class="request-card-committee">{{ $abbr }}</span>
      <x-ui.status-badge :status="$req->status" :label="$statusLabel" />
      @if($req->isOverdue())<x-ui.status-badge status="overdue" label="Overdue" />@endif
    </div>
  </header>
  <div class="request-row-main">
    <h2 class="document-title cr-card-title" id="{{ $modalId }}-card-title">@can('view', $req)<button type="button" class="cr-overview-trigger" data-open-modal="{{ $modalId }}" aria-haspopup="dialog" aria-label="Quick overview for {{ $req->reference() }}">{{ $req->subject }}</button>@else{{ $req->subject }}@endcan</h2>
    <p class="request-card-kind">{{ ucfirst($req->kind) }} request · {{ $req->source === \App\Models\CommitteeRequest::SOURCE_IMPORTED ? 'Imported' : 'Internal submission' }}</p>

  <dl class="document-meta request-row-meta">
    <div class="document-uploader">
      <dt>Requester</dt>
      <dd>@if($req->creator)<x-avatar :user="$req->creator" size="sm" />@endif<span>{{ $requester }}</span></dd>
    </div>
    <div><dt>{{ $req->isInStage(\App\Models\CommitteeRequest::STAGE_DRAFT) ? 'Draft saved' : 'Submitted' }}</dt><dd><time datetime="{{ $req->created_at->toIso8601String() }}">{{ $req->created_at->format('M j, Y') }}</time></dd>@if($req->isPending())<span class="cr-subtext">Pending for {{ $req->created_at->diffForHumans(null, true) }}</span>@endif</div>
    @if($waitingOn)<div><dt>Waiting on</dt><dd>{{ $waitingOn }}</dd></div>
    @elseif($unassigned)<div><dt>Assignment</dt><dd>Unassigned</dd></div>
    @elseif($req->assignee)<div><dt>Assigned to</dt><dd>{{ $req->assignee->name }}</dd></div>
    @else<div><dt>Assignment</dt><dd>Not recorded</dd></div>@endif
  </dl>
  </div>

  <footer class="request-card-footer">
    <time class="request-card-note" datetime="{{ $req->updated_at->toIso8601String() }}">Updated {{ $req->updated_at->diffForHumans() }}</time>
    @can('view', $req)
      <a class="btn btn-small request-card-detail" href="{{ $showUrl }}" aria-label="View details for {{ $req->reference() }}">View details<x-icon name="chevron-right" /></a>
    @endcan
    @if($manageOwnRequest ?? false)
      @include('committee-requests._management-actions')
    @endif
  </footer>
</article>
@if($renderDetails ?? true)
  @include('committee-requests._overview')
@endif
