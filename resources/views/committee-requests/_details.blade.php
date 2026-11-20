@php
  $modalId = 'committee-request-'.$prefix.'-'.$req->id;
  $abbr = $committeeAbbr[$req->committee_key] ?? strtoupper($req->committee_key);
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
  $reviewStarted = $req->activities->firstWhere('action', 'review_started');
  $projectHeadSubmission = $req->activities->sortBy('id')->last(fn ($activity) => $activity->action === \App\Models\CommitteeRequestActivity::ACTION_PROJECT_HEAD_SUBMITTED);
  $threeStageWorkflow = $req->source === \App\Models\CommitteeRequest::SOURCE_INTERNAL
    && ($req->isInStage(\App\Models\CommitteeRequest::STAGE_DRAFT)
      || $req->isInStage(\App\Models\CommitteeRequest::STAGE_COMMITTEE_REVIEW)
      || $req->activities->contains('action', \App\Models\CommitteeRequestActivity::ACTION_DRAFT_CREATED)
      || $projectHeadSubmission !== null);
  $hasReview = $req->reviewed_at !== null;
  $hasDecision = $req->decided_at !== null && in_array($req->status, ['approved', 'declined'], true);
  $overrideDecision = $req->activities->contains('action', 'approval_override');
  $reviewState = $hasReview ? 'done' : ($req->isInStage('review') || $req->isInStage(\App\Models\CommitteeRequest::STAGE_COMMITTEE_REVIEW) ? 'current' : 'pending');
  $decisionState = $hasDecision ? ($req->status === 'declined' ? 'declined' : 'done') : ($req->isInStage('approval') ? 'current' : 'pending');
  $fieldLabels = ['org' => 'Organization', 'request_type' => 'Request type', 'amount' => 'Amount', 'requesting_officer' => 'Requesting officer', 'assistance_type' => 'Assistance type', 'event_date' => 'Event date', 'document_type' => 'Document type', 'document_link' => 'Document link', 'project_title' => 'Project title', 'position_category' => 'Position category', 'specified_position' => 'Specified position', 'finalization_status' => 'Finalization status'];
  $activityLabels = ['submitted' => 'Request submitted', 'draft_created' => 'Request draft saved', 'project_head_submitted' => 'Project Head submitted for review', 'status_changed' => 'Status changed', 'remarks_updated' => 'Secretariat remarks updated', 'assigned' => 'Assignment updated', 'deadline_updated' => 'Deadline updated', 'comment_added' => 'Comment added', 'clarification_requested' => 'Clarification requested', 'review_started' => 'Review started', 'review_completed' => 'Review completed', 'approval_assigned' => 'Final approval assigned', 'approval_reassigned' => 'Final approval reassigned', 'approval_override' => 'Adviser emergency override', 'completed' => 'Request completed'];
@endphp
<x-modal :id="$modalId" size="large" :labelled-by="$modalId.'-title'" panel-class="cr-modal-panel" body-class="cr-modal-body" header-class="cr-modal-head" data-request-details-modal class="cr-modal" data-form-recovery-scope data-confirm-review="fields" data-confirm-record="{{ $req->reference() }} / {{ $req->subject }}">
    <x-slot:header>
      <span class="modal-heading-icon" aria-hidden="true"><x-icon name="file-text" /></span>
      <div><p class="cr-reference">{{ $req->reference() }} · {{ $abbr }} · {{ ucfirst($req->kind) }}</p><h2 class="uim-modal-title" id="{{ $modalId }}-title">{{ $req->subject }}</h2><p class="cr-head-status"><span class="request-status is-{{ $req->status }}">{{ $statusLabel }}</span>@if($req->source === 'imported')<span class="document-status">Imported submission</span>@endif</p></div>
      <button type="button" class="uim-modal-close icon-btn cr-close" data-close-modal aria-label="Close request details"><x-icon name="x" /></button>
    </x-slot:header>
    <div class="request-detail-tabs" data-doc-tabs data-convenience-form>
      <div class="document-modal-tabs" role="tablist" aria-label="Committee request information">
        <button type="button" role="tab" id="{{ $modalId }}-tab-overview" aria-selected="true" aria-controls="{{ $modalId }}-overview-panel" data-doc-tab="overview"><x-icon name="file-text" />Overview</button>
        @if(count($files))<button type="button" role="tab" id="{{ $modalId }}-tab-attachments" aria-selected="false" aria-controls="{{ $modalId }}-attachments-panel" tabindex="-1" data-doc-tab="attachments"><x-icon name="paperclip" />Attachments</button>@endif
        <button type="button" role="tab" id="{{ $modalId }}-tab-workflow" aria-selected="false" aria-controls="{{ $modalId }}-workflow-panel" tabindex="-1" data-doc-tab="workflow"><x-icon name="network" />Workflow</button>
        @if($req->activities->isNotEmpty())<button type="button" role="tab" id="{{ $modalId }}-tab-activity" aria-selected="false" aria-controls="{{ $modalId }}-activity-panel" tabindex="-1" data-doc-tab="activity"><x-icon name="activity" />Activity</button>@endif
      </div>
      <div id="{{ $modalId }}-overview-panel" role="tabpanel" aria-labelledby="{{ $modalId }}-tab-overview" data-doc-panel="overview" tabindex="0">
      <section class="cr-section" aria-labelledby="{{ $modalId }}-overview">
        <div class="cr-section-heading"><h3 id="{{ $modalId }}-overview"><x-icon name="layers" />Request summary</h3></div>
        <p><x-ui.copy-reference :value="$req->reference()" label="request reference" /></p>
        <div id="{{ $modalId }}-print-summary">
          <h3>CHS SC UIM — request summary</h3>
          <p>{{ $req->reference() }} · {{ $abbr }} · {{ $req->subject }}</p>
          <p>Status: {{ $statusLabel }}. Saved: {{ $formatDate($req->created_at) }}. Due: {{ $req->due_at ? $formatDate($req->due_at) : 'No deadline' }}.</p>
          <p>Approval does not mean completion. This printed snapshot does not grant access or certify delivery. Keep it private; check UIM for the current state.</p>
        </div>
        <button type="button" class="btn btn-small btn-outline" data-print-target="{{ $modalId }}-print-summary">Print request summary</button>
        @if($threeStageWorkflow && $req->isInStage(\App\Models\CommitteeRequest::STAGE_DRAFT))
          <p class="muted">Current stage: Project Head submission. Next responsible role: an authorized Project Head assigns an active Committee Member reviewer.</p>
        @elseif($threeStageWorkflow && $req->isInStage(\App\Models\CommitteeRequest::STAGE_COMMITTEE_REVIEW))
          <p class="muted">Current stage: Committee Member review. Next responsible reviewer: {{ $req->assignee?->name ?? 'assigned Committee Member unavailable' }}. The configured Facilitating Officer acts after review.</p>
        @elseif($threeStageWorkflow && $req->isInStage(\App\Models\CommitteeRequest::STAGE_APPROVAL))
          <p class="muted">Current stage: Facilitating Officer approval. Next responsible approver: {{ $req->approvalAssignee?->name ?? 'assigned Facilitating Officer unavailable' }}.</p>
        @elseif($req->status === 'approved')
          <p class="muted">The decision is recorded. Approved work remains open until it is marked complete.</p>
        @else
          <p class="muted">What happens next: existing submissions follow their recorded workflow; the assigned Facilitating Officer makes the final decision after review.</p>
        @endif
        <div class="request-overview-groups">
        <section><h4><x-icon name="members" />Requester and contact</h4><dl class="cr-info-grid">
          <div><dt>Requester</dt><dd>{{ $req->creator?->name ?? $req->requester_name ?? 'Former member' }}</dd></div>
          <div><dt>Email</dt><dd>@if($req->requester_email ?? $req->creator?->email){!! str_replace(['@', '.'], ['@<wbr>', '.<wbr>'], e($req->requester_email ?? $req->creator?->email)) !!}@else Not recorded @endif</dd></div>
        </dl></section>
        <section><h4><x-icon name="calendar" />Submission and deadline</h4><dl class="cr-info-grid">
          @if($threeStageWorkflow)
            <div><dt>Request draft saved</dt><dd>{{ $formatDate($req->created_at) }}</dd></div>
            @if($projectHeadSubmission)<div><dt>Project Head submitted</dt><dd>{{ $projectHeadSubmission->user?->name ?? 'Former member' }} · {{ $formatDate($projectHeadSubmission->created_at) }}</dd></div>@else<div><dt>Next responsible role</dt><dd>Project Head submission</dd></div>@endif
          @else
            <div><dt>Submitted</dt><dd>{{ $formatDate($submitted) }}</dd></div>
          @endif
          @if($req->source === 'imported')<div><dt>Received by UIM</dt><dd>{{ $formatDate($req->created_at) }}</dd></div>@endif
          <div><dt>Due date</dt><dd>{{ $req->due_at ? $formatDate($req->due_at) : 'No deadline' }}</dd></div>
        </dl></section>
        <section><h4><x-icon name="committees" />Committee and responsible officers</h4><dl class="cr-info-grid">
          <div><dt>Committee / category</dt><dd>{{ $abbr }} / {{ ucfirst($req->kind) }}</dd></div>
          <div><dt>{{ $threeStageWorkflow ? 'Committee Member reviewer' : 'Project Head reviewer' }}</dt><dd>{{ $req->reviewedBy?->name ?? $req->assignee?->name ?? 'Unassigned' }}</dd></div>
          <div><dt>Final approver</dt><dd>{{ $req->approvalAssignee?->name ?? 'Unassigned' }}@if($req->approval_position_snapshot)<span class="cr-subtext">{{ $req->approval_position_snapshot }}</span>@endif</dd></div>
          @if($req->approval_assigned_at)<div><dt>Final approval assigned</dt><dd>{{ $formatDate($req->approval_assigned_at) }}</dd></div>@endif
        </dl></section>
        <section><h4><x-icon name="layers" />Decision and completion</h4><dl class="cr-info-grid">
          <div><dt>Decision recorded</dt><dd>{{ $req->decided_at ? $formatDate($req->decided_at) : 'Awaiting decision' }}@if($req->decider)<span class="cr-subtext">{{ $req->decider->name }}</span>@endif</dd></div>
          <div><dt>Completion</dt><dd>{{ $req->completed_at ? $formatDate($req->completed_at) : ($req->status === 'approved' ? 'Pending fulfillment' : 'Not completed') }}</dd></div>
        </dl></section>
        </div>
        <details class="request-consent-evidence"><summary>Source and historical import metadata</summary>
        <dl class="cr-info-grid">
          <div><dt>Source</dt><dd>{{ $req->source === 'imported' ? 'Google Forms import' : 'Internal submission' }}</dd></div>
          @if($req->external_response_id)<div><dt>Form response reference</dt><dd class="cr-token">{{ $req->external_response_id }}</dd></div>@endif
          @if($req->external_form_id)<div><dt>Form identity</dt><dd class="cr-token">{{ $req->external_form_id }}</dd></div>@endif
        </dl>
        </details>
      </section>

      <section class="cr-section" aria-labelledby="{{ $modalId }}-answers">
        <div class="cr-section-heading"><h3 id="{{ $modalId }}-answers">Request details</h3><p>Original submitted answers. Empty values are shown as not provided.</p></div>
        @if($req->source === 'imported')<details class="request-consent-evidence"><summary>Original submission and privacy evidence</summary>@endif
        <dl class="cr-answers">
          @foreach($payload as $key => $value)
            @continue(in_array($key, ['attachment', 'attachments', 'import_attachment_references', 'submitted_at'], true))
            @if(in_array($key, ['description', 'details'], true) && is_string($value))
              @foreach(preg_split('/\r\n|\r|\n/', $value) as $line)
                @continue(trim($line) === '')
                @php($parts = explode(':', $line, 2))
                <div><dt>{{ count($parts) === 2 && trim($parts[0]) !== '' ? trim($parts[0]) : ucfirst($key) }}</dt><dd>{{ count($parts) === 2 && trim($parts[0]) !== '' ? ltrim($parts[1]) : $line }}</dd></div>
              @endforeach
              @if(trim($value) === '')<div><dt>{{ ucfirst($key) }}</dt><dd>Not provided</dd></div>@endif
            @else
              <div><dt>{{ $fieldLabels[$key] ?? ucfirst(str_replace('_', ' ', $key)) }}</dt><dd>@if($key === 'amount' && is_numeric($value)){{ number_format((float) $value, 2) }}@elseif($value === null || $value === '')Not provided @elseif($key === 'event_date' && is_string($value)){{ $formatDay($value) }}@elseif(is_bool($value)){{ $value ? 'Yes' : 'No' }}@elseif(is_array($value)){{ json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}@else{{ $value }}@endif</dd></div>
            @endif
          @endforeach
        </dl>
        @if($req->source === 'imported')</details>@endif
        @if($req->review_note)<div class="cr-note"><h4>{{ $threeStageWorkflow ? 'Committee Member review note' : 'Project Head review note' }}</h4><p>{{ $req->review_note }}</p></div>@endif
        @if($req->response_note)<div class="cr-note"><h4>Decision note</h4><p>{{ $req->response_note }}</p></div>@endif
        @if($req->approval_reassignment_reason)<div class="cr-note"><h4>Approval reassignment</h4><p>{{ $req->approval_reassignment_reason }}</p><span class="cr-subtext">{{ $req->approvalReassignedBy?->name ?? 'Officer unavailable' }}</span></div>@endif
        @if($req->resolution_notes)<div class="cr-note"><h4>Resolution notes</h4><p>{{ $req->resolution_notes }}</p></div>@endif
      </section>

      @unless(count($files))<p class="muted">No supporting documents were submitted.</p>@endunless
      </div>
      @if(count($files))
        <div id="{{ $modalId }}-attachments-panel" role="tabpanel" aria-labelledby="{{ $modalId }}-tab-attachments" data-doc-panel="attachments" tabindex="0" hidden>
          @include('committee-requests._files')
        </div>
      @endif

      <div id="{{ $modalId }}-workflow-panel" role="tabpanel" aria-labelledby="{{ $modalId }}-tab-workflow" data-doc-panel="workflow" tabindex="0" hidden>

      <section class="cr-section" aria-label="Optional document fulfillment">
        <h3>Optional document fulfillment</h3><p class="muted">This link does not approve, deliver or complete either workflow.</p>
        @if($req->documentFulfillment && auth()->user()->can('view', $req->documentFulfillment))
          <p>DR-{{ $req->documentFulfillment->id }} · {{ $req->documentFulfillment->lifecycleLabel() }}</p>
        @endif
        @can('linkFulfillment', $req)
        <form method="POST" action="{{ route('member.committee-requests.fulfillment', $req) }}" class="stack">@csrf
          <div class="field"><label for="fulfillment-{{ $req->id }}">Document request ID (blank to unlink)</label><input id="fulfillment-{{ $req->id }}" type="number" name="document_request_id" min="1" value="{{ $req->document_request_id }}" /></div>
          <button class="btn btn-outline" type="submit">Update fulfillment link</button>
        </form>
        @endcan
      </section>

      <section class="cr-section" aria-labelledby="{{ $modalId }}-workflow">
        <div class="cr-section-heading"><h3 id="{{ $modalId }}-workflow">Approval workflow</h3><p>{{ $threeStageWorkflow ? 'Project Head submission → assigned Committee Member review → Facilitating Officer approval. Approved work is completed separately.' : 'This existing or imported request keeps its recorded workflow. Exceptional overrides are recorded in history.' }}</p></div>
        <ol class="cr-stepper" aria-label="Approval workflow">
          <li class="is-{{ $threeStageWorkflow && $req->isInStage(\App\Models\CommitteeRequest::STAGE_DRAFT) ? 'current' : 'done' }}" @if($threeStageWorkflow && $req->isInStage(\App\Models\CommitteeRequest::STAGE_DRAFT)) aria-current="step" @endif><span class="cr-step-dot" aria-hidden="true">1</span><div><strong>{{ $threeStageWorkflow ? 'Project Head submission' : 'Request submitted' }}</strong><span>{{ $projectHeadSubmission ? ($projectHeadSubmission->user?->name ?? 'Former member').' · '.$formatDate($projectHeadSubmission->created_at) : ($threeStageWorkflow ? 'Authorized Project Head submits this draft' : $formatDate($submitted)) }}</span></div><span class="cr-step-state">{{ $threeStageWorkflow && $req->isInStage(\App\Models\CommitteeRequest::STAGE_DRAFT) ? 'Awaiting Project Head' : 'Recorded' }}</span></li>
          <li class="is-{{ $reviewState }}" @if($reviewState === 'current') aria-current="step" @endif><span class="cr-step-dot" aria-hidden="true">2</span><div><strong>{{ $threeStageWorkflow ? 'Committee Member review' : 'Project Head review' }}</strong><span>{{ $req->reviewedBy?->name ?? $req->assignee?->name ?? 'Unassigned' }}</span><span>{{ $hasReview ? $formatDate($req->reviewed_at) : ($reviewStarted ? 'Started '.$formatDate($reviewStarted->created_at) : 'No recorded review') }}</span></div><span class="cr-step-state">{{ $hasReview ? 'Reviewed' : ($reviewState === 'current' ? 'In progress' : ($req->isPending() ? 'Pending' : 'Not recorded')) }}</span></li>
          <li class="is-{{ $decisionState }}" @if($decisionState === 'current') aria-current="step" @endif><span class="cr-step-dot" aria-hidden="true">3</span><div><strong>{{ $overrideDecision ? 'Adviser emergency decision' : 'Facilitating Officer final decision' }}</strong><span>{{ ($hasDecision ? $req->decider?->name : $req->approvalAssignee?->name) ?? 'Unassigned' }}</span><span>{{ $hasDecision ? $formatDate($req->decided_at) : 'No recorded final decision' }}</span></div><span class="cr-step-state">{{ $hasDecision ? ucfirst($req->status) : ($decisionState === 'current' ? 'Awaiting decision' : ($req->isPending() ? 'Pending' : 'Not reached')) }}</span></li>
        </ol>
        @if($req->status === 'cancelled')<p class="cr-note">Request cancelled. Unrecorded workflow steps have not been marked complete.</p>@endif
      </section>

      @include('committee-requests._actions')
      </div>

      @if($req->activities->isNotEmpty())
      <div id="{{ $modalId }}-activity-panel" role="tabpanel" aria-labelledby="{{ $modalId }}-tab-activity" data-doc-panel="activity" tabindex="0" hidden>
      <section class="cr-section" aria-labelledby="{{ $modalId }}-history">
        <div class="cr-section-heading"><h3 id="{{ $modalId }}-history">Audit history</h3><p>Recorded events, officers, and remarks in chronological order.</p></div>
        <ol class="ui-history">
          @forelse($req->activities->sortBy('id') as $activity)
            @continue($activity->action === 'fulfillment_linked' && !auth()->user()->can('linkFulfillment', $req))
            <x-ui.history-entry :title="$activityLabels[$activity->action] ?? ucfirst(str_replace('_', ' ', $activity->action))" :time="$formatDate($activity->created_at)" :datetime="$activity->created_at->toIso8601String()" :actor="$activity->user?->name ?? ($req->source === 'imported' && $activity->action === 'submitted' ? 'Google Forms import' : 'Former member')">
              <x-slot:notes>
              @foreach($activity->meta ?? [] as $metaKey => $metaValue)
                @continue(in_array($metaKey, ['committee_key', 'kind', 'source', 'external_form_id', 'external_response_id', 'submitted_at', 'secretariat_remarks'], true))
                @continue($activity->action === 'remarks_updated' && !auth()->user()->can('updateRemarks', $req))
                <p class="ui-history-note"><strong>{{ ucfirst(str_replace('_', ' ', $metaKey)) }}:</strong> {{ is_array($metaValue) ? json_encode($metaValue, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : $metaValue }}</p>
              @endforeach
              </x-slot:notes>
            </x-ui.history-entry>
          @empty<li><x-ui.empty-state icon="inbox" title="No audit events recorded." variant="modal" size="sm" /></li>@endforelse
        </ol>
      </section>
      </div>
      @endif
    </div>
    <x-slot:footer><span>Private committee record · <span class="cr-keep">{{ $req->reference() }}</span></span></x-slot:footer>
</x-modal>
