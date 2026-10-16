@php
  $abbr = $committeeAbbr[$req->committee_key] ?? strtoupper($req->committee_key);
  $isManager = auth()->user()->can('manageWorkflow', $req);
  $canAssignReviewer = auth()->user()->can('assignReviewer', $req);
  $canStartReview = auth()->user()->can('startReview', $req);
  $canCompleteReview = auth()->user()->can('completeReview', $req);
  $canApprove = auth()->user()->can('approve', $req);
  $canDecline = auth()->user()->can('decline', $req);
  $canClarify = auth()->user()->can('requestClarification', $req);
  $canOverride = auth()->user()->can('emergencyOverride', $req);
  $activityLabels = [
    'submitted' => 'Request submitted',
    'status_changed' => 'Status changed',
    'remarks_updated' => 'Secretariat remarks updated',
    'assigned' => 'Assignment updated',
    'deadline_updated' => 'Deadline updated',
    'comment_added' => 'Comment added',
    'clarification_requested' => 'Clarification requested',
    'review_started' => 'Review started',
    'review_completed' => 'Review completed',
    'approval_assigned' => 'Final approval assigned',
    'approval_reassigned' => 'Final approval reassigned',
    'approval_override' => 'Adviser emergency override',
    'completed' => 'Request completed',
  ];
@endphp
<article class="document-card request-card">
  <div class="document-file" aria-hidden="true">
    <x-icon name="committees" />
    <span>{{ $abbr }}</span>
  </div>

  <div class="document-summary">
    <h2 class="document-title">{{ $req->subject }}</h2>
    <div class="document-labels">
      <span class="document-committee">{{ $abbr }}</span>
      <span class="document-status">{{ ucfirst($req->kind) }} request</span>
      @if($req->source === \App\Models\CommitteeRequest::SOURCE_IMPORTED)<span class="document-status">Imported submission</span>@endif
      @if($req->isOverdue())<span class="request-overdue">Overdue</span>@endif
    </div>
    @if($req->response_note)
      <p class="document-share-note">Response: {{ \Illuminate\Support\Str::limit($req->response_note, 140) }}</p>
    @endif
  </div>

  <p class="request-status is-{{ $req->status }}">{{ $req->stageLabel() }}</p>

  <dl class="document-meta">
    <div><dt>Submitted by</dt><dd>{{ $req->creator?->name ?? $req->requester_name ?? 'Former member' }}@if($req->requester_email)<br />{!! str_replace(['@', '.'], ['@<wbr>', '.<wbr>'], e($req->requester_email)) !!}@endif</dd></div>
    <div><dt>Date</dt><dd>{{ $req->created_at->diffForHumans() }}</dd></div>
    <div><dt>Decision</dt><dd>{{ $req->decided_at ? ($req->decider?->name ?? 'Former member').' · '.$req->decided_at->diffForHumans() : ($req->workflow_stage === 'approval' ? ($req->approvalAssignee?->name ?? 'Approver unavailable') : 'Awaiting review') }}</dd></div>
    <div><dt>Reviewer</dt><dd>{{ $req->assignee?->name ?? 'Unassigned' }}</dd></div>
    <div><dt>Due date</dt><dd>{{ $req->due_at?->timezone(config('app.timezone'))->format('M j, Y g:i A') ?? 'No deadline' }}</dd></div>
    <div><dt>Completion</dt><dd>{{ $req->completed_at?->timezone(config('app.timezone'))->format('M j, Y g:i A') ?? ($req->status === 'approved' ? 'Pending fulfillment' : 'Not applicable') }}</dd></div>
  </dl>

  <div class="document-actions">
    @if(isset($req->payload['attachment']['path']))
      <a class="btn btn-small btn-quiet" href="{{ route($prefix.'.committee-requests.attachment', $req) }}">Supporting document</a>
    @endif
    @php($requestDetails = trim((string) ($req->payload['description'] ?? $req->payload['details'] ?? '')))
    @if($requestDetails !== '')
      <details class="request-details">
        <summary class="btn btn-small btn-outline">Request details</summary>
        <div class="request-details-body">
          <p>{!! nl2br(e($requestDetails)) !!}</p>
        </div>
      </details>
    @endif
    <details class="request-details">
      <summary class="btn btn-small btn-outline">Timeline and workflow</summary>
      <div class="request-details-body">
        <ol class="request-timeline" aria-label="Request timeline">
          @foreach($req->activities as $activity)
            <li>
              <div class="request-timeline-head">
                <strong>{{ $activityLabels[$activity->action] ?? ucfirst(str_replace('_', ' ', $activity->action)) }}</strong>
                <time datetime="{{ $activity->created_at->toIso8601String() }}">{{ $activity->created_at->timezone(config('app.timezone'))->format('M j, Y g:i A') }}</time>
              </div>
              <span class="muted">{{ $activity->user?->name ?? ($req->source === \App\Models\CommitteeRequest::SOURCE_IMPORTED ? 'Google Forms import' : 'Former member') }}</span>
              @if(isset($activity->meta['body']))<p>{{ $activity->meta['body'] }}</p>@endif
            </li>
          @endforeach
        </ol>

        @if($canAssignReviewer)
          <form method="POST" action="{{ route($prefix.'.committee-requests.assignment.update', $req) }}" class="request-workflow-form">
            @csrf @method('PUT')
            <label for="assignee-{{ $prefix }}-{{ $req->id }}">Responsible officer</label>
            <div class="request-inline-form">
              <select id="assignee-{{ $prefix }}-{{ $req->id }}" name="assigned_to">
                <option value="">Unassigned</option>
                @foreach($assigneeOptions[$req->committee_key] ?? [] as $assignee)
                  <option value="{{ $assignee['id'] }}" {{ (int) $req->assigned_to === $assignee['id'] ? 'selected' : '' }}>{{ $assignee['name'] }}{{ $assignee['position'] ? ' · '.$assignee['position'] : '' }}</option>
                @endforeach
              </select>
              <button class="btn btn-small btn-outline" type="submit">Save</button>
            </div>
          </form>
          <form method="POST" action="{{ route($prefix.'.committee-requests.deadline.update', $req) }}" class="request-workflow-form">
            @csrf @method('PUT')
            <label for="due-{{ $prefix }}-{{ $req->id }}">Due date</label>
            <div class="request-inline-form">
              <input id="due-{{ $prefix }}-{{ $req->id }}" type="datetime-local" name="due_at" value="{{ $req->due_at?->timezone(config('app.timezone'))->format('Y-m-d\\TH:i') }}" />
              <button class="btn btn-small btn-outline" type="submit">Save</button>
            </div>
          </form>
        @endif

        @if($req->isOpenForWorkflow())
          <form method="POST" action="{{ route($prefix.'.committee-requests.comments.store', $req) }}" class="request-workflow-form">
            @csrf
            <input type="hidden" name="kind" value="comment" />
            <label for="comment-{{ $prefix }}-{{ $req->id }}">Add comment</label>
            <textarea id="comment-{{ $prefix }}-{{ $req->id }}" name="body" rows="2" maxlength="5000" required placeholder="Add a relevant update"></textarea>
            <button class="btn btn-small btn-outline" type="submit">Post comment</button>
          </form>
        @endif

        @if($canClarify)
          <form method="POST" action="{{ route($prefix.'.committee-requests.comments.store', $req) }}" class="request-workflow-form">
            @csrf
            <input type="hidden" name="kind" value="clarification" />
            <label for="clarification-{{ $prefix }}-{{ $req->id }}">Request clarification</label>
            <textarea id="clarification-{{ $prefix }}-{{ $req->id }}" name="body" rows="2" maxlength="5000" required placeholder="Describe the information needed"></textarea>
            <button class="btn btn-small btn-outline" type="submit">Request clarification</button>
          </form>
          @endif

        @if($canStartReview)
          <form method="POST" action="{{ route($prefix.'.committee-requests.claim', $req) }}" class="request-workflow-form">
            @csrf
            <button class="btn btn-small btn-primary" type="submit">Claim and start review</button>
          </form>
        @endif

        @if($canCompleteReview)
          <form method="POST" action="{{ route($prefix.'.committee-requests.review.complete', $req) }}" class="request-workflow-form">
            @csrf
            <label for="approval-{{ $prefix }}-{{ $req->id }}">Final approver</label>
            <select id="approval-{{ $prefix }}-{{ $req->id }}" name="approval_assignee_id" required>
              <option value="">Select a Facilitating Officer</option>
              @foreach($approverOptions[$req->committee_key] ?? [] as $approver)
                <option value="{{ $approver['id'] }}">{{ $approver['name'] }} · {{ $approver['position'] }}</option>
              @endforeach
            </select>
            <label for="review-note-{{ $prefix }}-{{ $req->id }}">Review handoff note</label>
            <textarea id="review-note-{{ $prefix }}-{{ $req->id }}" name="review_note" rows="2" maxlength="5000" required placeholder="Record completeness and eligibility findings"></textarea>
            <label for="recommendation-{{ $prefix }}-{{ $req->id }}">Non-binding recommendation</label>
            <select id="recommendation-{{ $prefix }}-{{ $req->id }}" name="recommendation">
              <option value="">No recommendation</option>
              <option value="approve">Recommend approval</option>
              <option value="decline">Recommend decline</option>
            </select>
            <button class="btn btn-small btn-primary" type="submit">Complete review</button>
          </form>
        @endif

        @if($req->isInStage('approval') && auth()->user()->can('reassignApproval', $req))
          <form method="POST" action="{{ route('admin.committee-requests.approval-assignee.update', $req) }}" class="request-workflow-form">
            @csrf @method('PUT')
            <label for="reassign-approval-{{ $req->id }}">Reassign final approver</label>
            <select id="reassign-approval-{{ $req->id }}" name="approval_assignee_id" required>
              <option value="">Select a Facilitating Officer</option>
              @foreach($approverOptions[$req->committee_key] ?? [] as $approver)
                <option value="{{ $approver['id'] }}" @selected((int) $req->approval_assignee_id === $approver['id'])>{{ $approver['name'] }} · {{ $approver['position'] }}</option>
              @endforeach
            </select>
            <textarea name="reason" rows="2" minlength="10" maxlength="5000" required placeholder="Reason for manual reassignment"></textarea>
            <button class="btn btn-small btn-outline" type="submit">Reassign approver</button>
          </form>
        @endif

        @if($isManager && $req->status === 'approved' && ! $req->completed_at)
          <form method="POST" action="{{ route($prefix.'.committee-requests.complete', $req) }}" class="request-workflow-form">
            @csrf
            <label for="resolution-{{ $prefix }}-{{ $req->id }}">Resolution notes</label>
            <textarea id="resolution-{{ $prefix }}-{{ $req->id }}" name="resolution_notes" rows="2" maxlength="5000" placeholder="Optional completion note"></textarea>
            <button class="btn btn-small btn-primary" type="submit">Mark completed</button>
          </form>
        @endif
      </div>
    </details>
    @if($canApprove || $canDecline)
      @if($canApprove)
      <form method="POST" action="{{ route($prefix.'.committee-requests.decide', $req) }}" data-confirm data-confirm-title="Approve request?" data-confirm-message="The submitter is notified of your decision." data-confirm-action="Approve" data-confirm-variant="default">
        @csrf
        <input type="hidden" name="status" value="approved" />
        <button class="btn btn-small btn-primary" type="submit">Approve</button>
      </form>
      @endif
      @if($canDecline)
      <form method="POST" action="{{ route($prefix.'.committee-requests.decide', $req) }}" data-confirm data-confirm-title="Decline request?" data-confirm-message="The submitter sees “Declined” and your note — nothing else." data-confirm-action="Decline" data-confirm-variant="danger">
        @csrf
        <input type="hidden" name="status" value="declined" />
        <button class="btn btn-small btn-danger" type="submit">Decline</button>
      </form>
      @endif
    @endif
    @if($canOverride)
      <form method="POST" action="{{ route('admin.committee-requests.override', $req) }}" class="request-workflow-form">
        @csrf
        <label for="override-reason-{{ $req->id }}">Emergency override reason</label>
        <textarea id="override-reason-{{ $req->id }}" name="reason" rows="2" minlength="10" maxlength="5000" required placeholder="Exceptional recovery reason"></textarea>
        <label><input type="checkbox" name="confirmed" value="1" required /> I confirm this is an exceptional Adviser override.</label>
        <select name="status" required><option value="approved">Approve</option><option value="declined">Decline</option></select>
        <button class="btn btn-small btn-danger" type="submit">Record emergency override</button>
      </form>
    @endif
    @if($prefix === 'admin' && auth()->user()->can('updateRemarks', $req))
      <form method="POST" action="{{ route($prefix.'.committee-requests.remarks.update', $req) }}" class="request-remarks-form">
        @csrf @method('PUT')
        <label for="remarks-{{ $req->id }}">Secretariat-only remarks</label>
        <textarea id="remarks-{{ $req->id }}" name="secretariat_remarks" rows="2" maxlength="5000" placeholder="Visible to the secretariat only">{{ $req->secretariat_remarks }}</textarea>
        <button class="btn btn-small btn-outline" type="submit">Save remarks</button>
      </form>
    @endif
  </div>
</article>
