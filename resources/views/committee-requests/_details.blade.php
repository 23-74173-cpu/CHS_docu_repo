@php
  $payload = $req->payload ?? [];
  $files = $req->supportingAttachments();
  $formatDate = function ($value) {
    if (!$value) return 'Not recorded';
    try { return \Illuminate\Support\Carbon::parse($value)->timezone(config('app.timezone'))->format('M j, Y · g:i A'); }
    catch (\Throwable) { return (string) $value; }
  };
  $formatDay = function ($value) {
    try { return \Illuminate\Support\Carbon::parse($value)->format('M j, Y'); }
    catch (\Throwable) { return (string) $value; }
  };
  $submitted = $payload['submitted_at'] ?? $req->created_at;
  $reviewStarted = $req->activities->firstWhere('action', 'review_started');
  $hasReview = $req->reviewed_at !== null;
  $hasDecision = $req->decided_at !== null && in_array($req->status, ['approved', 'declined'], true);
  $overrideDecision = $req->activities->contains('action', 'approval_override');
  $reviewState = $hasReview ? 'done' : ($req->isInStage('review') ? 'current' : 'pending');
  $decisionState = $hasDecision ? ($req->status === 'declined' ? 'declined' : 'done') : ($req->isInStage('approval') ? 'current' : 'pending');
  $fieldLabels = ['org' => 'Organization', 'request_type' => 'Request type', 'amount' => 'Amount', 'requesting_officer' => 'Requesting officer', 'assistance_type' => 'Assistance type', 'event_date' => 'Event date', 'document_type' => 'Document type', 'document_link' => 'Document link', 'project_title' => 'Project title', 'position_category' => 'Position category', 'specified_position' => 'Specified position', 'finalization_status' => 'Finalization status'];
  $activityLabels = ['submitted' => 'Request submitted', 'status_changed' => 'Status changed', 'remarks_updated' => 'Secretariat remarks updated', 'assigned' => 'Assignment updated', 'deadline_updated' => 'Deadline updated', 'comment_added' => 'Comment added', 'clarification_requested' => 'Clarification requested', 'review_started' => 'Review started', 'review_completed' => 'Review completed', 'approval_assigned' => 'Final approval assigned', 'approval_reassigned' => 'Final approval reassigned', 'approval_override' => 'Adviser emergency override', 'completed' => 'Request completed'];
@endphp
<div class="uim-modal cr-modal" id="{{ $modalId }}" role="dialog" aria-modal="true" aria-labelledby="{{ $modalId }}-title" data-request-details-modal hidden>
  <div class="uim-modal-backdrop" data-close-modal></div>
  <div class="uim-modal-panel cr-modal-panel" role="document">
    <header class="uim-modal-head cr-modal-head">
      <div><p class="cr-reference">{{ $req->reference() }} · {{ $abbr }} · {{ ucfirst($req->kind) }}</p><h2 class="uim-modal-title" id="{{ $modalId }}-title">{{ $req->subject }}</h2><p class="cr-head-status"><span class="request-status is-{{ $req->status }}">{{ $statusLabel }}</span>@if($req->source === 'imported')<span class="document-status">Imported submission</span>@endif</p></div>
      <button type="button" class="icon-btn cr-close" data-close-modal aria-label="Close request details"><x-icon name="x" /></button>
    </header>
    <div class="uim-modal-body cr-modal-body">
      <section class="cr-section" aria-labelledby="{{ $modalId }}-overview">
        <div class="cr-section-heading"><h3 id="{{ $modalId }}-overview">Request overview</h3><p>Submitted information and responsible officers.</p></div>
        <p class="muted">What happens next: the configured Project Head review comes first; the assigned Facilitating Officer then makes the final decision. Approved requests remain open until the work is marked complete.</p>
        <dl class="cr-info-grid">
          <div><dt>Requester</dt><dd>{{ $req->creator?->name ?? $req->requester_name ?? 'Former member' }}</dd></div>
          <div><dt>Email</dt><dd>@if($req->requester_email ?? $req->creator?->email){!! str_replace(['@', '.'], ['@<wbr>', '.<wbr>'], e($req->requester_email ?? $req->creator?->email)) !!}@else Not recorded @endif</dd></div>
          <div><dt>Committee / category</dt><dd>{{ $abbr }} / {{ ucfirst($req->kind) }}</dd></div>
          <div><dt>Source</dt><dd>{{ $req->source === 'imported' ? 'Google Forms import' : 'Internal submission' }}</dd></div>
          <div><dt>Submitted</dt><dd>{{ $formatDate($submitted) }}</dd></div>
          @if($req->source === 'imported')<div><dt>Received by UIM</dt><dd>{{ $formatDate($req->created_at) }}</dd></div>@endif
          <div><dt>Due date</dt><dd>{{ $req->due_at ? $formatDate($req->due_at) : 'No deadline' }}</dd></div>
          <div><dt>Project Head reviewer</dt><dd>{{ $req->assignee?->name ?? $req->reviewedBy?->name ?? 'Unassigned' }}</dd></div>
          <div><dt>Final approver</dt><dd>{{ $req->approvalAssignee?->name ?? 'Unassigned' }}@if($req->approval_position_snapshot)<span class="cr-subtext">{{ $req->approval_position_snapshot }}</span>@endif</dd></div>
          <div><dt>Decision recorded</dt><dd>{{ $req->decided_at ? $formatDate($req->decided_at) : 'Awaiting decision' }}@if($req->decider)<span class="cr-subtext">{{ $req->decider->name }}</span>@endif</dd></div>
          <div><dt>Completion</dt><dd>{{ $req->completed_at ? $formatDate($req->completed_at) : ($req->status === 'approved' ? 'Pending fulfillment' : 'Not completed') }}</dd></div>
          @if($req->external_response_id)<div><dt>Form response reference</dt><dd class="cr-token">{{ $req->external_response_id }}</dd></div>@endif
          @if($req->external_form_id)<div><dt>Form identity</dt><dd class="cr-token">{{ $req->external_form_id }}</dd></div>@endif
          @if($req->approval_assigned_at)<div><dt>Final approval assigned</dt><dd>{{ $formatDate($req->approval_assigned_at) }}</dd></div>@endif
        </dl>
      </section>

      <section class="cr-section" aria-labelledby="{{ $modalId }}-answers">
        <div class="cr-section-heading"><h3 id="{{ $modalId }}-answers">Request details</h3><p>Original submitted answers. Empty values are shown as not provided.</p></div>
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
        @if($req->review_note)<div class="cr-note"><h4>Project Head review note</h4><p>{{ $req->review_note }}</p></div>@endif
        @if($req->response_note)<div class="cr-note"><h4>Decision note</h4><p>{{ $req->response_note }}</p></div>@endif
        @if($req->approval_reassignment_reason)<div class="cr-note"><h4>Approval reassignment</h4><p>{{ $req->approval_reassignment_reason }}</p><span class="cr-subtext">{{ $req->approvalReassignedBy?->name ?? 'Officer unavailable' }}</span></div>@endif
        @if($req->resolution_notes)<div class="cr-note"><h4>Resolution notes</h4><p>{{ $req->resolution_notes }}</p></div>@endif
      </section>

      @include('committee-requests._files')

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
        <div class="cr-section-heading"><h3 id="{{ $modalId }}-workflow">Approval workflow</h3><p>Project Head review precedes the Facilitating Officer’s final decision. Exceptional overrides are recorded in history.</p></div>
        <ol class="cr-stepper" aria-label="Approval workflow">
          <li class="is-done" @if($req->isInStage('submitted')) aria-current="step" @endif><span class="cr-step-dot" aria-hidden="true">1</span><div><strong>Request submitted</strong><span>{{ $formatDate($submitted) }}</span></div><span class="cr-step-state">{{ $req->isInStage('submitted') ? 'Awaiting review' : 'Recorded' }}</span></li>
          <li class="is-{{ $reviewState }}" @if($reviewState === 'current') aria-current="step" @endif><span class="cr-step-dot" aria-hidden="true">2</span><div><strong>Project Head review</strong><span>{{ $req->reviewedBy?->name ?? $req->assignee?->name ?? 'Unassigned' }}</span><span>{{ $hasReview ? $formatDate($req->reviewed_at) : ($reviewStarted ? 'Started '.$formatDate($reviewStarted->created_at) : 'No recorded review') }}</span></div><span class="cr-step-state">{{ $hasReview ? 'Reviewed' : ($reviewState === 'current' ? 'In progress' : ($req->isPending() ? 'Pending' : 'Not recorded')) }}</span></li>
          <li class="is-{{ $decisionState }}" @if($decisionState === 'current') aria-current="step" @endif><span class="cr-step-dot" aria-hidden="true">3</span><div><strong>{{ $overrideDecision ? 'Adviser emergency decision' : 'Facilitating Officer final decision' }}</strong><span>{{ ($hasDecision ? $req->decider?->name : $req->approvalAssignee?->name) ?? 'Unassigned' }}</span><span>{{ $hasDecision ? $formatDate($req->decided_at) : 'No recorded final decision' }}</span></div><span class="cr-step-state">{{ $hasDecision ? ucfirst($req->status) : ($decisionState === 'current' ? 'Awaiting decision' : ($req->isPending() ? 'Pending' : 'Not reached')) }}</span></li>
        </ol>
        @if($req->status === 'cancelled')<p class="cr-note">Request cancelled. Unrecorded workflow steps have not been marked complete.</p>@endif
      </section>

      @include('committee-requests._actions')

      <section class="cr-section" aria-labelledby="{{ $modalId }}-history">
        <div class="cr-section-heading"><h3 id="{{ $modalId }}-history">Audit history</h3><p>Recorded events, officers, and remarks in chronological order.</p></div>
        <ol class="cr-history">
          @forelse($req->activities->sortBy('id') as $activity)
            @continue($activity->action === 'fulfillment_linked' && !auth()->user()->can('linkFulfillment', $req))
            <li><div class="cr-history-heading"><strong>{{ $activityLabels[$activity->action] ?? ucfirst(str_replace('_', ' ', $activity->action)) }}</strong><time datetime="{{ $activity->created_at->toIso8601String() }}">{{ $formatDate($activity->created_at) }}</time></div><span class="cr-subtext">{{ $activity->user?->name ?? ($req->source === 'imported' && $activity->action === 'submitted' ? 'Google Forms import' : 'Former member') }}</span>
              @foreach($activity->meta ?? [] as $metaKey => $metaValue)
                @continue(in_array($metaKey, ['committee_key', 'kind', 'source', 'external_form_id', 'external_response_id', 'submitted_at', 'secretariat_remarks'], true))
                @continue($activity->action === 'remarks_updated' && !auth()->user()->can('updateRemarks', $req))
                <p class="cr-audit-value"><span>{{ ucfirst(str_replace('_', ' ', $metaKey)) }}:</span> {{ is_array($metaValue) ? json_encode($metaValue, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : $metaValue }}</p>
              @endforeach
            </li>
          @empty<li>No audit events recorded.</li>@endforelse
        </ol>
      </section>
    </div>
    <footer class="uim-modal-foot cr-modal-foot"><span>Private committee record · <span class="cr-keep">{{ $req->reference() }}</span></span><button type="button" class="btn btn-outline" data-close-modal>Close details</button></footer>
  </div>
</div>
