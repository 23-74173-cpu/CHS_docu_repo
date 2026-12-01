@php
  $isCads = $guest->committee_key === 'cads';
  $user = auth()->user();
  $reviewActions = ['claim' => 'Claim review', 'forward' => 'Forward for approval', 'approve' => 'Approve', 'corrections' => 'Request corrections', 'reject' => 'Reject'];
  $reviewCopy = [
      'claim' => ['Claim guest review?', 'Assign this guest review to you. No approval or delivery will be recorded.', 'Claim review'],
      'forward' => ['Forward guest request?', 'Send this request to the selected approver with your notes. It is not approved or delivered by this action.', 'Forward for approval'],
      'approve' => ['Approve guest request?', 'Approve this request. Delivery and guest-confirmed receipt must still be recorded separately.', 'Approve request'],
      'corrections' => ['Request corrections?', 'Record required corrections with your notes. This does not approve or fulfill the request.', 'Request corrections'],
      'reject' => ['Reject guest request?', 'Reject this request with your reason. This does not deliver a document or confirm receipt.', 'Reject request'],
  ];
  $canReview = collect(array_keys($reviewActions))->contains(fn (string $action) => $user->can($action, $guest))
      || $user->can('assignTrackingNumber', $guest)
      || ($user->can('confirmEmail', $guest) && !$guest->deliveryEligible());
  $canDeliver = !$isCads && $user->can('deliver', $guest);
  $reviewHistory = $guest->activities->whereIn('action', ['forward', 'approve', 'reject', 'corrections']);
@endphp
<div class="request-workspace-action-stack" data-convenience-form data-form-recovery-scope data-confirm-review="fields" data-confirm-record="{{ $guest->reference }}">
  @if($canReview)
    <section class="request-workspace-panel" aria-labelledby="guest-review-actions-{{ $guest->id }}">
      <p class="request-workspace-eyebrow">Authorized actions</p>
      <h3 id="guest-review-actions-{{ $guest->id }}">Review and approval</h3>
      @foreach($reviewActions as $action => $label)
        @can($action, $guest)
          <form method="POST" action="{{ route('guest-requests.transition', $guest) }}" class="guest-workflow-form stack request-workspace-form" data-confirm data-confirm-title="{{ $reviewCopy[$action][0] }}" data-confirm-message="{{ $reviewCopy[$action][1] }}" data-confirm-action="{{ $reviewCopy[$action][2] }}" data-confirm-variant="{{ $action === 'reject' ? 'danger' : ($action === 'corrections' ? 'warning' : 'default') }}">
            @csrf
            <input type="hidden" name="action" value="{{ $action }}" />
            @if($action !== 'claim')
              <div class="field"><label for="notes-{{ $guest->id }}-{{ $action }}">Decision notes (required)</label><textarea id="notes-{{ $guest->id }}-{{ $action }}" name="notes" required maxlength="5000"></textarea></div>
            @endif
            @if($action === 'forward')
              <div class="field"><label for="approver-{{ $guest->id }}">Facilitating Officer</label><select id="approver-{{ $guest->id }}" name="approval_assignee_id" required><option value="">Select an approver</option>@foreach($approvers[$guest->committee_key] ?? [] as $approver)<option value="{{ $approver['id'] }}">{{ $approver['name'] }}</option>@endforeach</select></div>
            @endif
            <button type="submit" class="btn {{ $action === 'reject' ? 'btn-danger' : 'btn-primary' }}">{{ $label }}</button>
          </form>
        @endcan
      @endforeach
      @if($isCads)
        @can('assignTrackingNumber', $guest)
          <form method="POST" action="{{ route('guest-requests.transition', $guest) }}" class="guest-workflow-form stack request-workspace-form" data-confirm data-confirm-title="Assign tracking number?" data-confirm-message="Assign the selected tracking number once. A notification will be queued for the requester; receipt confirmation remains separate." data-confirm-action="Assign tracking number" data-confirm-variant="warning">
            @csrf <input type="hidden" name="action" value="assign_tracking_number" />
            <div class="field"><label for="tracking-number-{{ $guest->id }}">Tracking number</label><input id="tracking-number-{{ $guest->id }}" name="tracking_number" type="text" required maxlength="120" autocomplete="off" /></div>
            <div class="field"><label for="tracking-note-{{ $guest->id }}">Secretariat note (optional)</label><textarea id="tracking-note-{{ $guest->id }}" name="tracking_note" maxlength="5000"></textarea></div>
            <button type="submit" class="btn btn-primary">Assign tracking number</button>
          </form>
        @endcan
      @endif
      <h4>Review history</h4>
      @if($reviewHistory->isNotEmpty())
        <ol class="request-workspace-history">@foreach($reviewHistory as $event)<x-ui.history-entry :title="ucfirst(str_replace('_', ' ', $event->action))" :time="$event->created_at->copy()->timezone('Asia/Manila')->format('M j, Y g:i A').' PHT'" :actor="$event->actor?->name ?? 'Former officer'" :note="$event->notes" />@endforeach</ol>
      @else
        <x-ui.empty-state icon="inbox" title="No review history recorded." variant="section" size="sm" />
      @endif
    </section>
  @endif

  @can('confirmEmail', $guest)
    @if(!$guest->deliveryEligible())
      <section class="request-workspace-panel" aria-labelledby="guest-confirm-email-{{ $guest->id }}">
        <h3 id="guest-confirm-email-{{ $guest->id }}">Recipient confirmation</h3>
        <form method="POST" action="{{ route('guest-requests.confirm-email', $guest) }}" class="guest-workflow-form stack request-workspace-form" data-confirm data-confirm-title="Record recipient verification?" data-confirm-message="Record verification of {{ $guest->requester_email }} using your notes. This does not send a file or confirm receipt." data-confirm-action="Record verification" data-confirm-variant="warning">
          @csrf
          <div class="field"><label for="confirm-email-{{ $guest->id }}">Re-enter the requester email</label><input id="confirm-email-{{ $guest->id }}" type="email" name="email" required /></div>
          <div class="field"><label for="confirm-notes-{{ $guest->id }}">How was the recipient verified?</label><textarea id="confirm-notes-{{ $guest->id }}" name="notes" required maxlength="5000"></textarea></div>
          <button class="btn btn-outline" type="submit">Record confirmation</button>
        </form>
      </section>
    @endif
  @endcan

  @if($canDeliver)
    <section class="request-workspace-panel" aria-labelledby="guest-delivery-{{ $guest->id }}">
      <h3 id="guest-delivery-{{ $guest->id }}">Fulfillment and delivery</h3>
      @can('deliver', $guest)
        @if($guest->deliveryEligible())
          @php($committeeDocuments = $documents[$guest->committee_key] ?? [])
          @if(count($committeeDocuments))
            <p class="muted">Select an approved committee document. The verified requester receives a private, expiring download link by email and confirms receipt separately.</p>
            <form method="POST" action="{{ route('guest-requests.deliver', $guest) }}" class="guest-workflow-form stack request-workspace-form" data-confirm data-confirm-title="Queue document delivery?" data-confirm-message="Queue a private, server-expiring link for the selected approved document to {{ $guest->requester_email }}. Queuing is not delivery or receipt confirmation. Check the authoritative delivery result for the exact expiry." data-confirm-action="Queue delivery">
              @csrf
              <div class="field"><label for="deliver-doc-{{ $guest->id }}">Approved committee document</label><select id="deliver-doc-{{ $guest->id }}" name="document_id" required><option value="">Select a document</option>@foreach($committeeDocuments as $document)<option value="{{ $document->id }}">{{ $document->title }}</option>@endforeach</select></div>
              <button type="submit" class="btn btn-primary">Queue delivery</button>
            </form>
          @else
            <x-ui.empty-state icon="documents" title="No approved documents available" description="This committee needs an approved document before delivery can be queued." variant="section" size="sm" />
          @endif
          <h4>Delivery attempts</h4>
          @if($guest->deliveryAttempts->isNotEmpty())
            <ol class="request-workspace-history">@foreach($guest->deliveryAttempts as $attempt)<x-ui.history-entry :title="ucfirst($attempt->status)" :time="($attempt->sent_at ?? $attempt->failed_at ?? $attempt->queued_at)?->copy()->timezone('Asia/Manila')->format('M j, Y g:i A').(($attempt->sent_at ?? $attempt->failed_at ?? $attempt->queued_at) ? ' PHT' : '')" :note="$attempt->error_message" />@endforeach</ol>
          @else
            <x-ui.empty-state icon="timer" title="No delivery attempts yet." description="Attempts appear here after you queue a document." variant="section" size="sm" />
          @endif
          @foreach($guest->deliveryAttempts->where('status', 'failed') as $failed)
            <form method="POST" action="{{ route('guest-requests.deliver', $guest) }}" class="guest-workflow-form request-workspace-form" data-confirm data-confirm-title="Retry failed delivery?" data-confirm-message="Retry failed attempt {{ $failed->id }}. Its previous link will be revoked and a new private link queued for {{ $guest->requester_email }}. Check the new attempt for its outcome; this is not a retry of an uncertain submission." data-confirm-action="Retry delivery" data-confirm-variant="warning">
              @csrf <input type="hidden" name="document_id" value="{{ $failed->grant->document_id }}" /><input type="hidden" name="retry_attempt_id" value="{{ $failed->id }}" />
              <button type="submit" class="btn btn-outline">Retry failed delivery (attempt {{ $failed->id }})</button>
            </form>
          @endforeach
        @else
          <x-ui.empty-state icon="lock" title="Delivery unlocks after requester email verification." variant="section" size="sm" />
        @endif
      @endcan
    </section>
  @endif

  @foreach($guest->deliveryGrants as $grant)
    <section class="request-workspace-panel request-workspace-grant" aria-label="Delivery link status">
      <div class="document-share-row"><span>Downloads {{ $grant->download_count }}/{{ $grant->download_limit }} · {{ $grant->revoked_at ? 'Revoked' : ($grant->expires_at->isPast() ? 'Expired' : 'Active') }}</span><span><x-ui.expiry :value="$grant->expires_at" /></span></div>
      @can('revoke', $guest)
        @if(!$grant->revoked_at)
          <form method="POST" action="{{ route('guest-requests.revoke', [$guest, $grant]) }}" class="guest-workflow-form stack request-workspace-form" data-confirm data-confirm-title="Revoke delivery link?" data-confirm-message="The link and its receipt capability stop granting access. Files and history are retained." data-confirm-action="Revoke">
            @csrf <x-actor-password />
            <div class="field"><label for="revoke-{{ $grant->id }}">Revocation reason</label><input id="revoke-{{ $grant->id }}" type="text" name="reason" required minlength="3" maxlength="2000" /></div>
            <button class="btn btn-danger" type="submit">Revoke delivery link</button>
          </form>
        @endif
      @endcan
    </section>
  @endforeach

  @can('inviteReceipt', $guest)
    <form method="POST" action="{{ route('guest-requests.invite-receipt', $guest) }}" class="request-workspace-panel request-workspace-form" data-confirm data-confirm-title="Send tracking receipt invitation?" data-confirm-message="The verified guest receives a separate expiring confirmation link. This does not mark the request fulfilled." data-confirm-action="Send invitation">
      @csrf
      <h3>Guest receipt</h3>
      <button class="btn btn-outline" type="submit">Send tracking receipt invitation</button>
    </form>
  @endcan

  @can('recover', $guest)
    <form method="POST" action="{{ route('guest-requests.recover', $guest) }}" class="request-workspace-panel stack request-workspace-form" data-confirm data-confirm-title="Recover guest review?" data-confirm-message="Assign a current configured reviewer or approver. No approval stage is bypassed." data-confirm-action="Recover review">
      @csrf
      <h3>Administrative recovery</h3>
      <div class="field"><label for="recover-stage-{{ $guest->id }}">Review stage</label><select id="recover-stage-{{ $guest->id }}" name="stage"><option value="review">Review</option><option value="approval">Approval (review must be complete)</option></select></div>
      <div class="field"><label for="recover-user-{{ $guest->id }}">Configured officer</label><select id="recover-user-{{ $guest->id }}" name="user_id" required>@foreach($reviewers[$guest->committee_key] ?? [] as $reviewer)<option value="{{ $reviewer->id }}">Reviewer · {{ $reviewer->name }}</option>@endforeach @foreach($approvers[$guest->committee_key] ?? [] as $approver)<option value="{{ $approver['id'] }}">Approver · {{ $approver['name'] }}</option>@endforeach</select></div>
      <div class="field"><label for="recover-reason-{{ $guest->id }}">Recovery reason</label><textarea id="recover-reason-{{ $guest->id }}" name="reason" required minlength="3" maxlength="2000"></textarea></div>
      <button class="btn btn-outline" type="submit">Recover guest review</button>
    </form>
  @endcan
</div>
