<div class="guest-detail-layout">
<section class="guest-detail-section guest-summary" aria-labelledby="guest-summary-{{ $guest->id }}">
  <h3 id="guest-summary-{{ $guest->id }}">Request summary</h3>
  <div class="guest-summary-grid">
    <div><span>Reference</span><strong>{{ $guest->reference }}@if($guest->tracking_number) · {{ $guest->tracking_number }}@endif</strong></div>
    <div><span>Status</span><strong>{{ $guest->lifecycleLabel() }}</strong></div>
    <div><span>Committee</span><strong>{{ strtoupper($guest->committee_key) }}</strong></div>
    <div><span>Requester</span><strong>{{ $guest->requester_name }}</strong><span class="muted">{{ $guest->requester_email }}</span></div>
  </div>
  <p class="muted guest-flow-note">Approval, email delivery, download, and guest-confirmed receipt are separate events.</p>
  @if($guest->fulfilled_at)<p class="guest-receipt-note">Guest confirmed receipt {{ $guest->fulfilled_at->timezone('Asia/Manila')->format('M j, Y g:i A') }} PHT.</p>@endif
</section>

@if($guest->committee_key === 'cads')
@php($cads = $guest->cadsFields())
@php($documentUrl = $guest->safeCadsDocumentUrl())
<section class="guest-detail-section" aria-labelledby="guest-imported-{{ $guest->id }}">
  <h3 id="guest-imported-{{ $guest->id }}">Imported request information</h3>
  <dl class="document-detail-grid">
    <div><dt>Position category</dt><dd>{{ $cads['position_category'] ?? 'Not provided' }}</dd></div>
    <div><dt>Specified position</dt><dd>{{ $cads['specified_position'] ?? 'Not provided' }}</dd></div>
    <div><dt>Document type(s)</dt><dd>{{ is_array($cads['document_types'] ?? null) ? implode(', ', $cads['document_types']) : ($cads['document_types'] ?? 'Not provided') }}</dd></div>
    <div><dt>Project title</dt><dd>{{ $cads['project_title'] ?? 'Not provided' }}</dd></div>
    <div><dt>Finalization status</dt><dd>{{ $cads['finalization_status'] ?? 'Not provided' }}</dd></div>
    <div><dt>Document link</dt><dd>@if($documentUrl)<a href="{{ $documentUrl }}" target="_blank" rel="noopener noreferrer">Open Document</a>@else<span class="muted">No safe document link was imported.</span>@endif</dd></div>
  </dl>
  @if($guest->tracking_number)
    <p><strong>Tracking number:</strong> {{ $guest->tracking_number }} · assigned by {{ $guest->trackingAssignee?->name ?? 'Former officer' }} @if($guest->tracking_assigned_at) · {{ $guest->tracking_assigned_at->copy()->timezone('Asia/Manila')->format('M j, Y g:i A') }} PHT @endif</p>
    @if($guest->tracking_assignment_note)<p><strong>Secretariat note:</strong> {{ $guest->tracking_assignment_note }}</p>@endif
  @endif
  @if($guest->cadsAnswers())
    <details class="guest-cads-answers"><summary class="btn btn-small btn-quiet">Show imported answers</summary>
      <dl class="document-detail-grid" style="margin-top:.75rem">
        @foreach($guest->cadsAnswers() as $answerLabel => $answerValues)
          @php($answerValues = is_array($answerValues) ? $answerValues : [$answerValues])
          <div><dt>{{ $answerLabel }}</dt><dd>{{ implode(', ', $answerValues) ?: 'No answer' }}</dd></div>
        @endforeach
      </dl>
    </details>
  @endif
</section>
@else
<section class="guest-detail-section" aria-labelledby="guest-imported-{{ $guest->id }}">
  <h3 id="guest-imported-{{ $guest->id }}">Imported request information</h3>
  <dl class="document-detail-grid"><div><dt>Request type</dt><dd>{{ $guest->request_type }}</dd></div><div><dt>Details</dt><dd>{{ $guest->details }}</dd></div></dl>
</section>
@endif

<section class="guest-detail-section" aria-labelledby="guest-files-{{ $guest->id }}">
  <h3 id="guest-files-{{ $guest->id }}">Submitted files</h3>
  @forelse($guest->attachments as $attachment)
    <p>{{ $attachment->name }} · @if($attachment->status === 'available')<a href="{{ route('guest-requests.attachment', [$guest, $attachment]) }}">Download private attachment</a>@else <span class="muted">Attachment unavailable</span> @endif</p>
  @empty
    <p class="muted">No attachments were submitted with this request.</p>
  @endforelse
</section>

<section class="guest-detail-section" aria-labelledby="guest-review-{{ $guest->id }}">
  <h3 id="guest-review-{{ $guest->id }}">Review and approval</h3>
  @foreach(['claim' => 'Claim review', 'forward' => 'Forward for approval', 'approve' => 'Approve', 'corrections' => 'Request corrections', 'reject' => 'Reject'] as $action => $label)
    @can($action, $guest)
      <form method="POST" action="{{ route('guest-requests.transition', $guest) }}" class="guest-workflow-form stack" data-confirm data-confirm-title="{{ $label }}?" data-confirm-action="{{ $label }}" data-confirm-variant="{{ $action === 'reject' ? 'danger' : ($action === 'corrections' ? 'warning' : 'default') }}">
        @csrf <input type="hidden" name="action" value="{{ $action }}" />
        @if($action !== 'claim')<div class="field"><label for="notes-{{ $guest->id }}-{{ $action }}">Decision notes (required)</label><textarea id="notes-{{ $guest->id }}-{{ $action }}" name="notes" required maxlength="5000"></textarea></div>@endif
        @if($action === 'forward')<div class="field"><label for="approver-{{ $guest->id }}">Facilitating Officer</label><select id="approver-{{ $guest->id }}" name="approval_assignee_id" required><option value="">Select an approver</option>@foreach($approvers[$guest->committee_key] ?? [] as $approver)<option value="{{ $approver['id'] }}">{{ $approver['name'] }}</option>@endforeach</select></div>@endif
        <button type="submit" class="btn {{ $action === 'reject' ? 'btn-danger' : 'btn-primary' }}">{{ $label }}</button>
      </form>
    @endcan
  @endforeach
  @if($guest->committee_key === 'cads')
    @can('assignTrackingNumber', $guest)
      <form method="POST" action="{{ route('guest-requests.transition', $guest) }}" class="guest-workflow-form stack" data-confirm data-confirm-title="Assign this tracking number?" data-confirm-message="This value can only be assigned once and will be emailed to the requester." data-confirm-action="Assign tracking number">
        @csrf <input type="hidden" name="action" value="assign_tracking_number" />
        <div class="field"><label for="tracking-number-{{ $guest->id }}">Tracking number</label><input id="tracking-number-{{ $guest->id }}" name="tracking_number" type="text" required maxlength="120" autocomplete="off" /></div>
        <div class="field"><label for="tracking-note-{{ $guest->id }}">Secretariat note (optional)</label><textarea id="tracking-note-{{ $guest->id }}" name="tracking_note" maxlength="5000"></textarea></div>
        <button type="submit" class="btn btn-primary">Assign tracking number</button>
      </form>
    @endcan
  @endif
</section>

@can('confirmEmail', $guest)
  @if(! $guest->deliveryEligible())
    <section class="guest-detail-section" aria-labelledby="guest-verification-{{ $guest->id }}">
      <h3 id="guest-verification-{{ $guest->id }}">Verification and recipient confirmation</h3>
      <form method="POST" action="{{ route('guest-requests.confirm-email', $guest) }}" class="guest-workflow-form stack" data-confirm data-confirm-title="Confirm requester email?" data-confirm-action="Record confirmation" data-confirm-variant="warning">
        @csrf
        <div class="field"><label for="confirm-email-{{ $guest->id }}">Re-enter the requester email</label><input id="confirm-email-{{ $guest->id }}" type="email" name="email" required /></div>
        <div class="field"><label for="confirm-notes-{{ $guest->id }}">How was the recipient verified?</label><textarea id="confirm-notes-{{ $guest->id }}" name="notes" required maxlength="5000"></textarea></div>
        <button class="btn btn-outline" type="submit">Record confirmation</button>
      </form>
    </section>
  @endif
@endcan

@if($guest->committee_key !== 'cads')
  @can('deliver', $guest)
    <section class="guest-detail-section guest-fulfillment" aria-labelledby="guest-fulfillment-{{ $guest->id }}">
      <h3 id="guest-fulfillment-{{ $guest->id }}">Fulfillment and delivery</h3>
      @if($guest->deliveryEligible())
        <p class="muted">Select an approved committee document. The verified requester receives a private, expiring download link by email and confirms receipt separately.</p>
        <form method="POST" action="{{ route('guest-requests.deliver', $guest) }}" class="guest-workflow-form stack" data-confirm data-confirm-title="Queue document delivery?" data-confirm-message="A private expiring link is emailed to the verified requester address." data-confirm-action="Queue delivery" data-confirm-variant="default">
          @csrf
          <div class="field"><label for="deliver-doc-{{ $guest->id }}">Approved committee document</label><select id="deliver-doc-{{ $guest->id }}" name="document_id" required><option value="">Select a document</option>@foreach($documents[$guest->committee_key] ?? [] as $document)<option value="{{ $document->id }}">{{ $document->title }}</option>@endforeach</select></div>
          <button type="submit" class="btn btn-primary">Queue delivery</button>
        </form>
        @if($guest->deliveryAttempts->count())
          <h4>Delivery attempts</h4>
          <ol class="document-activity-list">
            @foreach($guest->deliveryAttempts as $attempt)<li><span class="document-activity-marker" aria-hidden="true"></span><div><strong>{{ ucfirst($attempt->status) }}</strong><p>{{ ($attempt->sent_at ?? $attempt->failed_at ?? $attempt->queued_at)?->copy()->timezone('Asia/Manila')->format('M j, Y g:i A') }}@if($attempt->sent_at ?? $attempt->failed_at ?? $attempt->queued_at) PHT @endif @if($attempt->error_message) · {{ $attempt->error_message }}@endif</p></div></li>@endforeach
          </ol>
        @endif
        @foreach($guest->deliveryAttempts->where('status', 'failed') as $failed)
          <form method="POST" action="{{ route('guest-requests.deliver', $guest) }}" class="guest-workflow-form" data-confirm data-confirm-title="Retry failed delivery?" data-confirm-action="Retry delivery" data-confirm-variant="warning">
            @csrf <input type="hidden" name="document_id" value="{{ $failed->grant->document_id }}" /><input type="hidden" name="retry_attempt_id" value="{{ $failed->id }}" />
            <button type="submit" class="btn btn-outline">Retry failed delivery (attempt {{ $failed->id }})</button>
          </form>
        @endforeach
      @else
        <p class="muted">Delivery unlocks after requester email verification.</p>
      @endif
    </section>
  @endcan
@endif

<section class="guest-detail-section" aria-labelledby="guest-history-{{ $guest->id }}">
  <h3 id="guest-history-{{ $guest->id }}">Activity and history</h3>
  <ol class="document-activity-list">
    @forelse($guest->activities as $activity)<li><div><strong>{{ ucfirst(str_replace('_', ' ', $activity->action)) }}</strong><p>{{ $activity->actor?->name ?? 'Google Forms import' }} · {{ $activity->created_at->copy()->timezone('Asia/Manila')->format('M j, Y g:i A') }} PHT · {{ $activity->from_status }} → {{ $activity->to_status }}</p><p>{{ $activity->notes }}</p></div></li>@empty<li class="muted">No activity recorded yet.</li>@endforelse
  </ol>
  @foreach($guest->deliveryGrants as $grant)
    <div class="document-share-row"><span>Downloads {{ $grant->download_count }}/{{ $grant->download_limit }} · {{ $grant->revoked_at ? 'Revoked' : ($grant->expires_at->isPast() ? 'Expired' : 'Active') }}</span><span>{{ $grant->expires_at->timezone('Asia/Manila')->format('M j, Y g:i A') }} PHT</span></div>
    @can('revoke', $guest)
      @if(!$grant->revoked_at)
        <form method="POST" action="{{ route('guest-requests.revoke', [$guest, $grant]) }}" class="guest-workflow-form stack" data-confirm data-confirm-title="Revoke delivery link?" data-confirm-message="The link and its receipt capability stop granting access. Files and history are retained." data-confirm-action="Revoke">@csrf
          <label for="revoke-{{ $grant->id }}">Revocation reason</label><input id="revoke-{{ $grant->id }}" type="text" name="reason" required minlength="3" maxlength="2000" /><button class="btn btn-danger" type="submit">Revoke delivery link</button>
        </form>
      @endif
    @endcan
  @endforeach
  @can('inviteReceipt', $guest)
    <form method="POST" action="{{ route('guest-requests.invite-receipt', $guest) }}" class="guest-workflow-form" data-confirm data-confirm-title="Send tracking receipt invitation?" data-confirm-message="The verified guest receives a separate expiring confirmation link. This does not mark the request fulfilled." data-confirm-action="Send invitation">@csrf
      <button class="btn btn-outline" type="submit">Send tracking receipt invitation</button>
    </form>
  @endcan
  @can('recover', $guest)
    <form method="POST" action="{{ route('guest-requests.recover', $guest) }}" class="guest-workflow-form stack" data-confirm data-confirm-title="Recover guest review?" data-confirm-message="Assign a current configured reviewer or approver. No approval stage is bypassed." data-confirm-action="Recover review">@csrf
      <div class="field"><label for="recover-stage-{{ $guest->id }}">Review stage</label><select id="recover-stage-{{ $guest->id }}" name="stage"><option value="review">Review</option><option value="approval">Approval (review must be complete)</option></select></div>
      <div class="field"><label for="recover-user-{{ $guest->id }}">Configured officer</label><select id="recover-user-{{ $guest->id }}" name="user_id" required>@foreach($reviewers[$guest->committee_key] ?? [] as $reviewer)<option value="{{ $reviewer->id }}">Reviewer · {{ $reviewer->name }}</option>@endforeach @foreach($approvers[$guest->committee_key] ?? [] as $approver)<option value="{{ $approver['id'] }}">Approver · {{ $approver['name'] }}</option>@endforeach</select></div>
      <div class="field"><label for="recover-reason-{{ $guest->id }}">Recovery reason</label><textarea id="recover-reason-{{ $guest->id }}" name="reason" required minlength="3" maxlength="2000"></textarea></div>
      <button class="btn btn-outline" type="submit">Recover guest review</button>
    </form>
  @endcan
</section>
</div>
