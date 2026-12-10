@extends('layouts.member')

@section('title', 'Committee request: '.$committeeRequest->reference())

@section('content')
@php
  $req = $committeeRequest;
  $abbr = \App\Services\CommitteeRegistry::abbrMap()[$req->committee_key] ?? strtoupper($req->committee_key);
  $statusLabel = $req->isPending() ? $req->stageLabel() : ($req->completed_at ? 'Completed' : ucfirst($req->status));
  $payload = $req->payload ?? [];
  $files = $req->supportingAttachments();
  $formatDate = function ($value) {
    if (!$value) return 'Not recorded';
    try { return \Illuminate\Support\Carbon::parse($value)->timezone('Asia/Manila')->format('M j, Y · g:i A').' PHT'; }
    catch (\Throwable) { return (string) $value; }
  };
  $formatDay = function ($value) {
    try { return \Illuminate\Support\Carbon::parse($value)->format('M j, Y'); }
    catch (\Throwable) { return (string) $value; }
  };
  $submitted = $payload['submitted_at'] ?? $req->created_at;
  $projectHeadSubmission = $req->activities->sortBy('id')->last(fn ($activity) => $activity->action === \App\Models\CommitteeRequestActivity::ACTION_PROJECT_HEAD_SUBMITTED);
  $threeStageWorkflow = $req->source === \App\Models\CommitteeRequest::SOURCE_INTERNAL
    && ($req->isInStage(\App\Models\CommitteeRequest::STAGE_DRAFT)
      || $req->isInStage(\App\Models\CommitteeRequest::STAGE_COMMITTEE_REVIEW)
      || $req->activities->contains('action', \App\Models\CommitteeRequestActivity::ACTION_DRAFT_CREATED)
      || $projectHeadSubmission !== null);
  $fieldLabels = ['org' => 'Organization', 'request_type' => 'Request type', 'amount' => 'Amount', 'requesting_officer' => 'Requesting officer', 'assistance_type' => 'Assistance type', 'event_date' => 'Event date', 'document_type' => 'Document type', 'document_link' => 'Document link', 'project_title' => 'Project title', 'position_category' => 'Position category', 'specified_position' => 'Specified position', 'finalization_status' => 'Finalization status'];
  $activityLabels = ['submitted' => 'Request submitted', 'draft_created' => 'Request draft saved', 'project_head_submitted' => 'Project Head submitted for review', 'status_changed' => 'Status changed', 'remarks_updated' => 'Secretariat remarks updated', 'assigned' => 'Assignment updated', 'deadline_updated' => 'Deadline updated', 'comment_added' => 'Comment added', 'clarification_requested' => 'Clarification requested', 'review_started' => 'Review started', 'review_completed' => 'Review completed', 'approval_assigned' => 'Final approval assigned', 'approval_reassigned' => 'Final approval reassigned', 'approval_override' => 'Adviser emergency override', 'completed' => 'Request completed'];
  $workflowStage = $req->stageLabel();
  $workflowOfficer = null;
  $workflowNextAction = 'Follow the recorded workflow and review the assigned officers below.';
  $canTakeWorkflowAction = false;
  if ($req->isInStage(\App\Models\CommitteeRequest::STAGE_DRAFT)) {
    $workflowNextAction = 'An authorized Project Head must submit this draft for Committee Member review.';
    $canTakeWorkflowAction = auth()->user()->can('submitForReview', $req);
  } elseif ($req->isInStage(\App\Models\CommitteeRequest::STAGE_COMMITTEE_REVIEW) || $req->isInStage('review')) {
    $workflowOfficer = $req->assignee?->name;
    $workflowNextAction = $workflowOfficer ? $workflowOfficer.' is expected to complete the review.' : 'An assigned reviewer is expected to complete the review.';
    $canTakeWorkflowAction = auth()->user()->can('startReview', $req) || auth()->user()->can('completeReview', $req);
  } elseif ($req->isInStage(\App\Models\CommitteeRequest::STAGE_APPROVAL)) {
    $workflowOfficer = $req->approvalAssignee?->name;
    $workflowNextAction = $workflowOfficer ? $workflowOfficer.' is expected to record the final decision.' : 'An assigned Facilitating Officer is expected to record the final decision.';
    $canTakeWorkflowAction = auth()->user()->can('approve', $req) || auth()->user()->can('decline', $req);
  } elseif ($req->status === 'approved') {
    $workflowNextAction = 'The approval is recorded. Authorized fulfillment must still be marked complete.';
    $canTakeWorkflowAction = auth()->user()->can('complete', $req);
  } elseif (in_array($req->status, ['declined', 'cancelled'], true)) {
    $workflowNextAction = 'This request has reached a final status; no further review decision is expected.';
  }
  $prefix = 'member';
  $committeeAbbr = \App\Services\CommitteeRegistry::abbrMap();
  $modalId = 'committee-request-member-'.$req->id;
  $hasReview = $req->reviewed_at !== null;
  $hasDecision = $req->decided_at !== null && in_array($req->status, ['approved', 'declined'], true);
  $overrideDecision = $req->activities->contains('action', 'approval_override');
  $reviewState = $hasReview ? 'done' : ($req->isInStage('review') || $req->isInStage(\App\Models\CommitteeRequest::STAGE_COMMITTEE_REVIEW) ? 'current' : 'pending');
  $decisionState = $hasDecision ? ($req->status === 'declined' ? 'declined' : 'done') : ($req->isInStage('approval') ? 'current' : 'pending');
  $requesterName = $req->creator?->name ?? $req->requester_name ?? 'Former member';
  $requesterEmail = $req->requester_email ?? $req->creator?->email;
  $requesterPhone = $req->requester_phone ?? null;
  $isDraft = $threeStageWorkflow && $req->isInStage(\App\Models\CommitteeRequest::STAGE_DRAFT);
  $firstStepDone = $threeStageWorkflow ? !$isDraft : true;
@endphp

<div class="cr-page-shell">
  <nav class="cr-kicker" aria-label="Breadcrumb">
    <a href="{{ route('member.committee-requests', request()->only(['page', 'q', 'status', 'sort', 'dir', 'date_from', 'date_to', 'overdue', 'assigned'])) }}">Committee requests</a>
    <span aria-hidden="true">›</span>
    <span aria-current="page">{{ $req->reference() }}</span>
  </nav>
  <p class="cr-eyebrow">Request workspace · {{ $abbr }} / {{ ucfirst($req->kind) }}</p>

  <div class="cr-header-layout">
  <x-page-header title="{{ $req->subject }}" subtitle="{{ $req->reference() }} · Created {{ $formatDay($req->created_at) }} · {{ $requesterName }}">
    <x-slot:titleAside>
      <span class="request-status is-{{ $req->status }}">{{ $statusLabel }}</span>
      @if($req->source === 'imported')<span class="document-status">Imported submission</span>@endif
    </x-slot:titleAside>
    <x-slot:actions>
      <button type="button" class="btn btn-small btn-outline" data-print-target="cr-print-summary-{{ $req->id }}">Print summary</button>
      <a class="btn btn-small btn-quiet" href="{{ route('member.committee-requests', request()->only(['page', 'q', 'status', 'sort', 'dir', 'date_from', 'date_to', 'overdue', 'assigned'])) }}"><x-icon name="chevron-left" /> Committee requests</a>
    </x-slot:actions>
  </x-page-header>
  </div>

  <div id="cr-print-summary-{{ $req->id }}" hidden>
    <h2>Committee request summary</h2>
    <dl>
      <dt>Reference</dt><dd>{{ $req->reference() }}</dd>
      <dt>Committee</dt><dd>{{ $abbr }}</dd>
      <dt>Status</dt><dd>{{ $statusLabel }}</dd>
      <dt>Workflow stage</dt><dd>{{ $workflowStage }}</dd>
      <dt>Submitted</dt><dd>{{ $formatDate($submitted) }}</dd>
    </dl>
  </div>

<div class="cr-workspace" data-request-id="{{ $req->id }}">
  <div class="cr-workspace-body">

    {{-- Approval progress: compact horizontal stepper --}}
    <section class="cr-a-section cr-workflow-section" aria-labelledby="cr-progress-heading">
      <div class="cr-a-section-head">
        <div class="head-left">
          <span class="cr-section-kicker">Progress</span>
          <h3 id="cr-progress-heading">Approval progress</h3>
          <p>Track every decision from submission through completion.</p>
        </div>
        <div class="head-right">
          <span class="cr-workflow-stage">{{ $workflowStage }}</span>
        </div>
      </div>
      <ol class="cr-stepper cr-a-stepper" aria-label="Approval workflow">
        <li class="cr-a-step {{ $isDraft ? 'current' : 'done' }}" @if($isDraft) aria-current="step" @endif>
          <span class="stepname">01 · {{ $threeStageWorkflow ? 'Project Head' : 'Submission' }}</span>
          <small>{{ $isDraft ? 'Awaiting submission' : ($projectHeadSubmission ? ($projectHeadSubmission->user?->name ?? 'Former member') : 'Recorded') }}</small>
        </li>
        <li class="cr-a-step is-{{ $reviewState === 'done' ? 'done' : ($reviewState === 'current' ? 'current' : '') }}" @if($reviewState === 'current') aria-current="step" @endif>
          <span class="stepname">02 · {{ $threeStageWorkflow ? 'CM Review' : 'PH Review' }}</span>
          <small>{{ $hasReview ? 'Reviewed' : ($reviewState === 'current' ? 'In progress' : ($req->isPending() ? 'Pending' : 'Not reached')) }}</small>
        </li>
        <li class="cr-a-step is-{{ $decisionState === 'done' ? 'done' : ($decisionState === 'current' ? 'current' : ($decisionState === 'declined' ? 'declined' : '')) }}" @if($decisionState === 'current') aria-current="step" @endif>
          <span class="stepname">03 · FO Decision</span>
          <small>{{ $hasDecision ? ucfirst($req->status) : ($decisionState === 'current' ? 'Awaiting decision' : ($req->isPending() ? 'Pending' : 'Not reached')) }}</small>
        </li>
        <li class="cr-a-step {{ $req->completed_at ? 'done' : ($req->status === 'approved' ? 'current' : '') }}" @if($req->status === 'approved') aria-current="step" @endif>
          <span class="stepname">04 · Completion</span>
          <small>{{ $req->completed_at ? 'Completed' : ($req->status === 'approved' ? 'Pending fulfillment' : 'Not started') }}</small>
        </li>
      </ol>
      @if($req->status === 'cancelled')<p class="cr-note">Request cancelled. Unrecorded workflow steps have not been marked complete.</p>@endif
      @if($req->status === 'approved' && !$req->completed_at)<p class="cr-note">Approved work remains open until it is marked complete. Completion is still required after approval.</p>@endif
    </section>

    {{-- Request overview: compact stats + kv grid --}}
    <section class="cr-a-section cr-overview" aria-labelledby="cr-overview-heading">
      <div class="cr-a-section-head">
        <div class="head-left">
          <span class="cr-section-kicker">Overview</span>
          <h3 id="cr-overview-heading">Request overview</h3>
          <p>Key details needed to understand this request at a glance.</p>
        </div>
        <div class="head-right">
          <span class="cr-a-iconbox" aria-hidden="true"><x-icon name="dashboard" /></span>
        </div>
      </div>
      <div class="cr-a-overview">
        <div class="cr-a-stat">
          <small>Requesting committee</small>
          <b>{{ $abbr }} · {{ ucfirst($req->kind) }}</b>
        </div>
        <div class="cr-a-stat">
          <small>Requester</small>
          <b>{{ $requesterName }}</b>
        </div>
        <div class="cr-a-stat">
          <small>{{ $threeStageWorkflow ? 'Draft saved' : 'Submitted' }}</small>
          <b>{{ $formatDay($req->created_at) }}</b>
        </div>
      </div>
      <div class="cr-a-kv-grid">
        <div class="cr-a-kv">
          <span class="kv-label">Email address</span>
          <span class="kv-value">{{ $requesterEmail ?: 'Not recorded' }}</span>
        </div>
        <div class="cr-a-kv">
          <span class="kv-label">Responsible Project Head</span>
          <span class="kv-value">{{ $threeStageWorkflow ? ($projectHeadSubmission?->user?->name ?? 'Not yet assigned') : ($req->reviewedBy?->name ?? 'Not assigned') }}</span>
        </div>
        <div class="cr-a-kv">
          <span class="kv-label">Due date</span>
          <span class="kv-value">{{ $req->due_at ? $formatDate($req->due_at) : 'No deadline' }}</span>
        </div>
        <div class="cr-a-kv">
          <span class="kv-label">Decision</span>
          <span class="kv-value">{{ $req->decided_at ? ($req->decider?->name ?? 'Recorded') : 'Pending review' }}</span>
        </div>
        @if($req->approval_position_snapshot)
          <div class="cr-a-kv">
            <span class="kv-label">Approver position</span>
            <span class="kv-value">{{ $req->approval_position_snapshot }}</span>
          </div>
        @endif
        @if($req->approval_assigned_at)
          <div class="cr-a-kv">
            <span class="kv-label">Final approval assigned</span>
            <span class="kv-value">{{ $formatDate($req->approval_assigned_at) }}</span>
          </div>
        @endif
        @if($req->completed_at)
          <div class="cr-a-kv">
            <span class="kv-label">Completed</span>
            <span class="kv-value">{{ $formatDate($req->completed_at) }}</span>
          </div>
        @endif
      </div>
      <div class="request-overview-groups">
        <section><h4><x-icon name="members" />Requester and contact</h4><dl class="cr-info-grid">
          <div><dt>Name</dt><dd>{{ $requesterName }}</dd></div>
          <div><dt>Email</dt><dd>{{ $requesterEmail }}</dd></div>
          <div><dt>Phone</dt><dd>{{ $requesterPhone ?: 'Not recorded' }}</dd></div>
        </dl></section>
        <section><h4><x-icon name="calendar" />Submission and deadline</h4><dl class="cr-info-grid">
          <div><dt>Submitted</dt><dd>{{ $formatDate($req->created_at) }}</dd></div>
          <div><dt>Due</dt><dd>{{ $req->due_at ? $formatDate($req->due_at) : 'No deadline' }}</dd></div>
        </dl></section>
        <section><h4><x-icon name="committees" />Committee and responsible officers</h4><dl class="cr-info-grid">
          <div><dt>Committee</dt><dd>{{ $abbr }} · {{ ucfirst($req->kind) }}</dd></div>
          <div><dt>Project Head</dt><dd>{{ $threeStageWorkflow ? ($projectHeadSubmission?->user?->name ?? 'Not assigned') : 'Not assigned' }}</dd></div>
        </dl></section>
        <section><h4><x-icon name="layers" />Decision and completion</h4><dl class="cr-info-grid">
          <div><dt>Decision</dt><dd>{{ $req->decided_at ? ($req->decider?->name ?? 'Recorded') : 'Pending' }}</dd></div>
          <div><dt>Completion</dt><dd>{{ $req->completed_at ? 'Completed' : 'Not started' }}</dd></div>
        </dl></section>
      </div>
      <details class="request-consent-evidence">
        <summary>Source and historical import metadata</summary>
        <div class="cr-a-kv-grid">
          <div class="cr-a-kv"><span class="kv-label">Source</span><span class="kv-value">{{ $req->source === 'imported' ? 'Google Forms import' : 'Internal submission' }}</span></div>
          @if($req->external_response_id)<div class="cr-a-kv"><span class="kv-label">Form response</span><span class="kv-value cr-token">{{ $req->external_response_id }}</span></div>@endif
          @if($req->external_form_id)<div class="cr-a-kv"><span class="kv-label">Form identity</span><span class="kv-value cr-token">{{ $req->external_form_id }}</span></div>@endif
        </div>
      </details>
      <div id="cr-print-summary" data-print-root aria-hidden="true" style="display:none">
        <h3>CHS SC UIM — request summary</h3>
        <p>{{ $req->reference() }} · {{ $abbr }} · {{ $req->subject }}</p>
        <p>Status: {{ $statusLabel }}. Saved: {{ $formatDate($req->created_at) }}.</p>
      </div>
    </section>

    {{-- Submitted details: 2-column answer grid --}}
    <section class="cr-a-section" id="a-details" aria-labelledby="cr-details-heading">
      <div class="cr-a-section-head">
        <div class="head-left">
          <span class="cr-section-kicker">Details</span>
          <h3 id="cr-details-heading">Submitted details</h3>
          <p>Original answers from the request form.</p>
        </div>
        <div class="head-right">
          {{ collect($payload)->reject(fn($v, $k) => in_array($k, ['attachment', 'attachments', 'import_attachment_references', 'submitted_at'], true))->count() }} fields
        </div>
      </div>
      @if($req->source === 'imported')<details class="request-consent-evidence"><summary>Original submission and privacy evidence</summary>@endif
      <div class="cr-a-answer-grid">
        @foreach($payload as $key => $value)
          @continue(in_array($key, ['attachment', 'attachments', 'import_attachment_references', 'submitted_at'], true))
          @if(in_array($key, ['description', 'details'], true) && is_string($value))
            @foreach(preg_split('/\r\n|\r|\n/', $value) as $line)
              @continue(trim($line) === '')
              @php($parts = explode(':', $line, 2))
              <div class="cr-a-answer"><span class="ans-label">{{ count($parts) === 2 && trim($parts[0]) !== '' ? trim($parts[0]) : ucfirst($key) }}</span><span class="ans-value">{{ count($parts) === 2 && trim($parts[0]) !== '' ? ltrim($parts[1]) : $line }}</span></div>
            @endforeach
            @if(trim($value) === '')<div class="cr-a-answer"><span class="ans-label">{{ ucfirst($key) }}</span><span class="ans-value">Not provided</span></div>@endif
          @else
            <div class="cr-a-answer"><span class="ans-label">{{ $fieldLabels[$key] ?? ucfirst(str_replace('_', ' ', $key)) }}</span><span class="ans-value">@if($key === 'amount' && is_numeric($value)){{ number_format((float) $value, 2) }}@elseif($value === null || $value === '')Not provided @elseif($key === 'event_date' && is_string($value)){{ $formatDay($value) }}@elseif(is_bool($value)){{ $value ? 'Yes' : 'No' }}@elseif(is_array($value)){{ json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}@else{{ $value }}@endif</span></div>
          @endif
        @endforeach
      </div>
      @if($req->source === 'imported')</details>@endif
      @if($req->review_note)<div class="cr-a-note"><h4>{{ $threeStageWorkflow ? 'Committee Member review note' : 'Project Head review note' }}</h4><p>{{ $req->review_note }}</p></div>@endif
      @if($req->response_note)<div class="cr-a-note"><h4>Decision note</h4><p>{{ $req->response_note }}</p></div>@endif
      @if($req->approval_reassignment_reason)<div class="cr-a-note"><h4>Approval reassignment</h4><p>{{ $req->approval_reassignment_reason }}</p><span class="cr-subtext">{{ $req->approvalReassignedBy?->name ?? 'Officer unavailable' }}</span></div>@endif
      @if($req->resolution_notes)<div class="cr-a-note"><h4>Resolution notes</h4><p>{{ $req->resolution_notes }}</p></div>@endif
    </section>

    {{-- Supporting files: compact callout --}}
    <section class="cr-a-section" id="a-files" aria-labelledby="cr-attachments-heading">
      <div class="cr-a-section-head">
        <div class="head-left">
          <span class="cr-section-kicker">Attachments</span>
          <h3 id="cr-attachments-heading">Supporting files</h3>
          <p>Documents shared as part of this request.</p>
        </div>
        <div class="head-right">
          {{ count($files) }} {{ \Illuminate\Support\Str::plural('file', count($files)) }}
        </div>
      </div>
      @if(count($files))
        @include('committee-requests._files')
      @else
        <div class="cr-a-callout">
          <span class="callout-icon" aria-hidden="true"><x-icon name="file-text" /></span>
          <div class="callout-body">
            <b>No documents attached</b>
            <p>If files are added to this request, they appear here with authorized download options.</p>
          </div>
        </div>
      @endif
    </section>

    {{-- Discussion: compact comment form --}}
    @can('comment', $req)
    <section class="cr-a-section" id="a-comments" aria-labelledby="{{ $modalId }}-discussion-heading">
      <div class="cr-a-section-head">
        <div class="head-left">
          <span class="cr-section-kicker">Discussion</span>
          <h3 id="{{ $modalId }}-discussion-heading">Discussion</h3>
          <p>Clarifications and updates stay with the request.</p>
        </div>
      </div>
      <form method="POST" action="{{ route($prefix.'.committee-requests.comments.store', $req) }}" class="cr-a-comment-form">
        @csrf <input type="hidden" name="kind" value="comment" />
        <label for="{{ $modalId }}-comment-body">Add a comment</label>
        <textarea id="{{ $modalId }}-comment-body" name="body" rows="3" maxlength="5000" data-character-count required placeholder="Write a comment or update..."></textarea>
        <div class="form-actions">
          @can('requestClarification', $req)
           <button class="btn btn-outline" type="button" onclick="document.getElementById('{{ $modalId }}-clarification')?.focus();">Request clarification</button>
          @endcan
          <button class="btn btn-primary" type="submit" data-pending-label="Posting comment…"><span data-submit-label>Post comment</span></button>
        </div>
      </form>
    </section>
    @endcan

    {{-- Activity history: compact list --}}
    @if($req->activities->isNotEmpty())
      <section class="cr-a-section" id="a-history" aria-labelledby="cr-activity-heading">
        <div class="cr-a-section-head">
          <div class="head-left">
            <span class="cr-section-kicker">Activity</span>
            <h3 id="cr-activity-heading">Activity history</h3>
            <p>A record of changes and workflow events.</p>
          </div>
          <div class="head-right">
            {{ $req->activities->count() }} {{ \Illuminate\Support\Str::plural('event', $req->activities->count()) }}
          </div>
        </div>
        <ol class="cr-a-activity-list">
          @forelse($req->activities->sortBy('id') as $activity)
            @continue($activity->action === 'fulfillment_linked' && !auth()->user()->can('linkFulfillment', $req))
            <li class="cr-a-activity-item">
              <span class="act-dot" aria-hidden="true">{{ $activity->action === 'completed' ? '✓' : '·' }}</span>
              <div class="act-body">
                <span class="act-title">{{ $activityLabels[$activity->action] ?? ucfirst(str_replace('_', ' ', $activity->action)) }}</span>
                @if($activity->action === \App\Models\CommitteeRequestActivity::ACTION_DRAFT_UPDATED)
                  <p class="act-meta">Changed fields: {{ collect($activity->meta['changed_fields'] ?? [])->filter(fn ($field) => is_string($field))->map(fn ($field) => $fieldLabels[$field] ?? ucfirst(str_replace('_', ' ', $field)))->implode(', ') }}</p>
                @endif
                @if(in_array($activity->action, [\App\Models\CommitteeRequestActivity::ACTION_COMMENT_ADDED, \App\Models\CommitteeRequestActivity::ACTION_CLARIFICATION_REQUESTED], true) && filled($activity->meta['body'] ?? null))
                  <p class="act-meta act-discussion-body">{{ $activity->meta['body'] }}</p>
                @endif
                <p class="act-meta">{{ $activity->user?->name ?? ($req->source === 'imported' && $activity->action === 'submitted' ? 'Google Forms import' : 'Former member') }} · Stage: {{ ucfirst($activity->action) }}</p>
              </div>
              <time class="act-time" datetime="{{ $activity->created_at->toIso8601String() }}">{{ $formatDate($activity->created_at) }}</time>
            </li>
          @empty
            <li><p class="muted">No audit events recorded.</p></li>
          @endforelse
        </ol>
      </section>
    @endif

  </div>

  {{-- Right sidebar: workflow status, responsible officers, authorized actions --}}
  <aside class="cr-workspace-sidebar" aria-label="Workflow actions">

    {{-- Your next step card --}}
    <section class="cr-a-side-card cr-sidebar-card cr-next-step">
      <span class="side-eyebrow">Your next step</span>
      <h3 class="side-title">{{ $isDraft ? 'Waiting for Project Head' : ($canTakeWorkflowAction ? 'Action available' : $workflowStage) }}</h3>
      <div class="cr-a-action-detail">
        <span class="ad-title">{{ $isDraft ? 'Submission required' : 'Current workflow' }}</span>
        <p class="ad-desc">{{ $workflowNextAction }}</p>
        @if($canTakeWorkflowAction)
          <button class="btn btn-primary" type="button" onclick="document.querySelector('.cr-actions')?.scrollIntoView({behavior:'smooth'});"><span>View available actions</span><x-icon name="arrow-up" /></button>
        @elseif($req->isInStage(\App\Models\CommitteeRequest::STAGE_DRAFT))
          <button class="btn btn-primary" type="button" onclick="document.querySelector('.cr-actions')?.scrollIntoView({behavior:'smooth'});"><span>View workflow guidance</span><x-icon name="arrow-up" /></button>
        @else
          <button class="btn btn-outline" type="button" onclick="document.querySelector('.cr-actions')?.scrollIntoView({behavior:'smooth'});"><span>View workflow details</span><x-icon name="arrow-up" /></button>
        @endif
      </div>
      @include('committee-requests._actions', ['workspaceActions' => true])
    </section>

    {{-- Responsible officers card --}}
    <section class="cr-a-side-card cr-sidebar-card">
      <h3 class="side-title">Responsible officers</h3>
      <div class="cr-a-officers cr-sidebar-officer">
        <span class="officer-label">Project Head</span>
        <span class="officer-value">{{ $threeStageWorkflow ? ($projectHeadSubmission?->user?->name ?? 'Not assigned') : ($req->reviewedBy?->name ?? 'Not assigned') }}</span>
        <span class="officer-label">CM Reviewer</span>
        <span class="officer-value">{{ $req->reviewedBy?->name ?? $req->assignee?->name ?? 'Not assigned' }}</span>
        <span class="officer-label">FO Approver</span>
        <span class="officer-value">{{ $req->approvalAssignee?->name ?? 'Not assigned' }}</span>
      </div>
      <div class="cr-a-actions-row cr-sidebar-safety">
        <span class="officer-label">Due date</span>
        <span class="officer-value">{{ $req->due_at ? $formatDate($req->due_at) : 'None' }}</span>
      </div>
    </section>

    {{-- More actions / navigation --}}
    <section class="cr-a-side-card">
      <h3 class="side-title">More actions</h3>
      <p class="sec-sub">Subject to your role and the current state.</p>
      @if(auth()->user()->can('editDraft', $req) || auth()->user()->can('cancel', $req))
        <div class="a-actions-panel">@include('committee-requests._management-actions')</div>
      @endif
      <div class="a-actions-panel">
        @can('comment', $req)
        <a class="btn btn-outline btn-small" href="#a-comments"><x-icon name="message-square" /> Add a comment</a>
        @endcan
        <a class="btn btn-outline btn-small" href="#a-history"><x-icon name="history" /> View history</a>
      </div>
      <details class="cr-sidebar-related">
        <summary>Related document request</summary>
        <p>Linking connects this committee request to an existing document request for reference. It does not approve, fulfill or complete either record.</p>
        @if($req->documentFulfillment && auth()->user()->can('view', $req->documentFulfillment))
          <p class="cr-related-current"><strong>Currently linked:</strong> DR-{{ $req->documentFulfillment->id }} · {{ $req->documentFulfillment->lifecycleLabel() }}</p>
        @endif
        @can('linkFulfillment', $req)
        <form method="POST" action="{{ route('member.committee-requests.fulfillment', $req) }}">
          @csrf
          <div class="field"><label for="fulfillment-{{ $req->id }}">Existing document request ID</label><input id="fulfillment-{{ $req->id }}" type="number" name="document_request_id" min="1" value="{{ $req->document_request_id }}" /></div>
          <button class="btn btn-outline" type="submit">Save related request</button>
        </form>
        @endcan
      </details>
      <p class="cr-a-warning">Private committee record · <span class="cr-keep">{{ $req->reference() }}</span></p>
      <x-ui.copy-reference :value="$req->reference()" label="request reference" compact />
    </section>

  </aside>
</div>
</div>
@endsection
