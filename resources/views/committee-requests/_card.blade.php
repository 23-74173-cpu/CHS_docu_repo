@php
  $abbr = $committeeAbbr[$req->committee_key] ?? strtoupper($req->committee_key);
  $isManager = auth()->user()->can('manageWorkflow', $req);
  $canDecide = auth()->user()->can('decide', $req);
  $activityLabels = [
    'submitted' => 'Request submitted',
    'status_changed' => 'Status changed',
    'remarks_updated' => 'Secretariat remarks updated',
    'assigned' => 'Assignment updated',
    'deadline_updated' => 'Deadline updated',
    'comment_added' => 'Comment added',
    'clarification_requested' => 'Clarification requested',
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
      @if($req->isOverdue())<span class="request-overdue">Overdue</span>@endif
    </div>
    @if($req->response_note)
      <p class="document-share-note">Response: {{ \Illuminate\Support\Str::limit($req->response_note, 140) }}</p>
    @endif
  </div>

  <p class="request-status is-{{ $req->status }}">{{ ucfirst($req->status) }}</p>

  <dl class="document-meta">
    <div><dt>Submitted by</dt><dd>{{ $req->creator?->name ?? 'Former member' }}</dd></div>
    <div><dt>Date</dt><dd>{{ $req->created_at->diffForHumans() }}</dd></div>
    <div><dt>Decision</dt><dd>{{ $req->decided_at ? ($req->decider?->name ?? 'Former member').' · '.$req->decided_at->diffForHumans() : 'Awaiting review' }}</dd></div>
    <div><dt>Assigned officer</dt><dd>{{ $req->assignee?->name ?? 'Unassigned' }}</dd></div>
    <div><dt>Due date</dt><dd>{{ $req->due_at?->timezone(config('app.timezone'))->format('M j, Y g:i A') ?? 'No deadline' }}</dd></div>
    <div><dt>Completion</dt><dd>{{ $req->completed_at?->timezone(config('app.timezone'))->format('M j, Y g:i A') ?? ($req->status === 'approved' ? 'Pending fulfillment' : 'Not applicable') }}</dd></div>
  </dl>

  <div class="document-actions">
    @if(isset($req->payload['attachment']['path']))
      <a class="btn btn-small btn-quiet" href="{{ route($prefix.'.committee-requests.attachment', $req) }}">Supporting document</a>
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
              <span class="muted">{{ $activity->user?->name ?? 'Former member' }}</span>
              @if(isset($activity->meta['body']))<p>{{ $activity->meta['body'] }}</p>@endif
            </li>
          @endforeach
        </ol>

        @if($isManager)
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

        @if($isManager && $req->isPending())
          <form method="POST" action="{{ route($prefix.'.committee-requests.comments.store', $req) }}" class="request-workflow-form">
            @csrf
            <input type="hidden" name="kind" value="clarification" />
            <label for="clarification-{{ $prefix }}-{{ $req->id }}">Request clarification</label>
            <textarea id="clarification-{{ $prefix }}-{{ $req->id }}" name="body" rows="2" maxlength="5000" required placeholder="Describe the information needed"></textarea>
            <button class="btn btn-small btn-outline" type="submit">Request clarification</button>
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
    @if($canDecide)
      <form method="POST" action="{{ route($prefix.'.committee-requests.decide', $req) }}" data-confirm data-confirm-title="Approve request?" data-confirm-message="The submitter is notified of your decision." data-confirm-action="Approve" data-confirm-variant="default">
        @csrf
        <input type="hidden" name="status" value="approved" />
        <button class="btn btn-small btn-primary" type="submit">Approve</button>
      </form>
      <form method="POST" action="{{ route($prefix.'.committee-requests.decide', $req) }}" data-confirm data-confirm-title="Decline request?" data-confirm-message="The submitter sees “Declined” and your note — nothing else." data-confirm-action="Decline" data-confirm-variant="danger">
        @csrf
        <input type="hidden" name="status" value="declined" />
        <button class="btn btn-small btn-danger" type="submit">Decline</button>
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
