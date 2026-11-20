{{--
  Guest request detail dialog body. The existing sections are grouped into
  tabs with the shared modal tab machinery (data-doc-tabs / data-doc-tab /
  data-doc-panel, see resources/views/documents/_detail-modal.blade.php).
  Panels stay in the DOM (hidden, never removed) so form input survives tab
  switches, and the dialog only scrolls inside its own panel — the page shell
  never resizes. Authorization (@can / @if) and route behavior are unchanged;
  only the presentation groups the sections that were already rendered here.
  Like documents/_detail-modal.blade.php, tabs with nothing to show for the
  current user are omitted (Fulfillment &amp; delivery, Review &amp; approval)
  so no tab ever opens empty.
--}}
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
    $reviewHistory = $guest->activities->whereIn('action', ['forward', 'approve', 'reject', 'corrections']);
    // A tab is only rendered when it can show at least one action (compare the
    // conditional tabs in documents/_detail-modal.blade.php). This mirrors the
    // @can guards inside the review panel below, so an approved/verified
    // request never opens a blank "Review & approval" tab. Keep both in sync.
    $canReview = $user !== null && (
        collect(array_keys($reviewActions))->contains(fn (string $action): bool => $user->can($action, $guest))
        || $user->can('assignTrackingNumber', $guest)
        || ($user->can('confirmEmail', $guest) && ! $guest->deliveryEligible())
    );
    $canDeliver = ! $isCads && $user?->can('deliver', $guest) === true;
@endphp
<div class="guest-request-modal-shell" data-doc-tabs data-convenience-form data-form-recovery-scope data-confirm-review="fields" data-confirm-record="{{ $guest->reference }}">
  <div class="guest-request-modal-tabs" role="tablist" aria-label="Guest request information">
    <button type="button" role="tab" id="guest-{{ $guest->id }}-tab-summary" aria-controls="guest-{{ $guest->id }}-panel-summary" aria-selected="true" data-doc-tab="summary">Summary</button>
    <button type="button" role="tab" id="guest-{{ $guest->id }}-tab-request" aria-controls="guest-{{ $guest->id }}-panel-request" aria-selected="false" tabindex="-1" data-doc-tab="request">Request info</button>
    <button type="button" role="tab" id="guest-{{ $guest->id }}-tab-files" aria-controls="guest-{{ $guest->id }}-panel-files" aria-selected="false" tabindex="-1" data-doc-tab="files">Files</button>
    @if($canReview)
      <button type="button" role="tab" id="guest-{{ $guest->id }}-tab-review" aria-controls="guest-{{ $guest->id }}-panel-review" aria-selected="false" tabindex="-1" data-doc-tab="review">Review &amp; approval</button>
    @endif
    @if($canDeliver)
      <button type="button" role="tab" id="guest-{{ $guest->id }}-tab-delivery" aria-controls="guest-{{ $guest->id }}-panel-delivery" aria-selected="false" tabindex="-1" data-doc-tab="delivery">Fulfillment &amp; delivery</button>
    @endif
    <button type="button" role="tab" id="guest-{{ $guest->id }}-tab-activity" aria-controls="guest-{{ $guest->id }}-panel-activity" aria-selected="false" tabindex="-1" data-doc-tab="activity">Activity</button>
  </div>

  <section class="guest-request-modal-panel" id="guest-{{ $guest->id }}-panel-summary" role="tabpanel" aria-labelledby="guest-{{ $guest->id }}-tab-summary" data-doc-panel="summary" tabindex="0">
    <div class="guest-detail-layout">
      <section class="guest-detail-section guest-summary" aria-labelledby="guest-summary-{{ $guest->id }}">
        <h3 id="guest-summary-{{ $guest->id }}">Request summary</h3>
        <div id="guest-{{ $guest->id }}-print-summary">
        <h4>CHS SC UIM — {{ $guest->fulfilled_at ? 'Recorded receipt' : 'Tracking summary' }}</h4>
        <div class="guest-summary-grid">
          <div><span>Reference</span><strong><x-ui.copy-reference :value="$guest->reference" label="request reference" /></strong></div>
          @if($guest->tracking_number)<div><span>Tracking number</span><x-ui.copy-reference :value="$guest->tracking_number" label="tracking number" /></div>@endif
          <div><span>Status</span><strong>{{ $guest->lifecycleLabel() }}</strong></div>
          <div><span>Committee</span><strong>{{ strtoupper($guest->committee_key) }}</strong></div>
          <div><span>Requester</span><strong>{{ $guest->requester_name }}</strong><span class="muted">{{ $guest->requester_email }}</span></div>
        </div>
        <p class="muted guest-flow-note">Approval, email delivery, download, and guest-confirmed receipt are separate events.</p>
        @if($guest->fulfilled_at)<p class="guest-receipt-note">Guest confirmed receipt {{ $guest->fulfilled_at->timezone('Asia/Manila')->format('M j, Y g:i A') }} PHT.</p>@endif
        <p class="field-hint">Private status snapshot, not proof of delivery or guest receipt. Check UIM for the current state.</p>
        </div>
        <button type="button" class="btn btn-small btn-outline" data-print-target="guest-{{ $guest->id }}-print-summary">{{ $guest->fulfilled_at ? 'Print recorded receipt' : 'Print tracking summary' }}</button>
      </section>
    </div>
  </section>

  <section class="guest-request-modal-panel" id="guest-{{ $guest->id }}-panel-request" role="tabpanel" aria-labelledby="guest-{{ $guest->id }}-tab-request" data-doc-panel="request" tabindex="0" hidden>
    <div class="guest-detail-layout">
      @if($isCads)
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
    </div>
  </section>

  <section class="guest-request-modal-panel" id="guest-{{ $guest->id }}-panel-files" role="tabpanel" aria-labelledby="guest-{{ $guest->id }}-tab-files" data-doc-panel="files" tabindex="0" hidden>
    <div class="guest-detail-layout">
      <section class="guest-detail-section" aria-labelledby="guest-files-{{ $guest->id }}">
        <h3 id="guest-files-{{ $guest->id }}">Submitted files</h3>
        @forelse($guest->attachments as $attachment)
          <p>{{ $attachment->name }} · @if($attachment->status === 'available')<a href="{{ route('guest-requests.attachment', [$guest, $attachment]) }}">Download private attachment</a>@else <span class="muted">Attachment unavailable</span> @endif</p>
        @empty
          <x-ui.empty-state icon="file" title="No attachments were submitted with this request." variant="modal" size="sm" />
        @endforelse
      </section>
    </div>
  </section>

  @if($canReview)
    <section class="guest-request-modal-panel" id="guest-{{ $guest->id }}-panel-review" role="tabpanel" aria-labelledby="guest-{{ $guest->id }}-tab-review" data-doc-panel="review" tabindex="0" hidden>
      <div class="guest-detail-layout">
        <section class="guest-detail-section" aria-labelledby="guest-review-{{ $guest->id }}">
          <h3 id="guest-review-{{ $guest->id }}">Review and approval</h3>
          @foreach($reviewActions as $action => $label)
            @can($action, $guest)
              <form method="POST" action="{{ route('guest-requests.transition', $guest) }}" class="guest-workflow-form stack" data-confirm data-confirm-title="{{ $reviewCopy[$action][0] }}" data-confirm-message="{{ $reviewCopy[$action][1] }}" data-confirm-action="{{ $reviewCopy[$action][2] }}" data-confirm-variant="{{ $action === 'reject' ? 'danger' : ($action === 'corrections' ? 'warning' : 'default') }}">
                @csrf <input type="hidden" name="action" value="{{ $action }}" />
                @if($action !== 'claim')<div class="field"><label for="notes-{{ $guest->id }}-{{ $action }}">Decision notes (required)</label><textarea id="notes-{{ $guest->id }}-{{ $action }}" name="notes" required maxlength="5000"></textarea></div>@endif
                @if($action === 'forward')<div class="field"><label for="approver-{{ $guest->id }}">Facilitating Officer</label><select id="approver-{{ $guest->id }}" name="approval_assignee_id" required><option value="">Select an approver</option>@foreach($approvers[$guest->committee_key] ?? [] as $approver)<option value="{{ $approver['id'] }}">{{ $approver['name'] }}</option>@endforeach</select></div>@endif
                <button type="submit" class="btn {{ $action === 'reject' ? 'btn-danger' : 'btn-primary' }}">{{ $label }}</button>
              </form>
            @endcan
          @endforeach
          @if($isCads)
            @can('assignTrackingNumber', $guest)
              <form method="POST" action="{{ route('guest-requests.transition', $guest) }}" class="guest-workflow-form stack" data-confirm data-confirm-title="Assign tracking number?" data-confirm-message="Assign the selected tracking number once. A notification will be queued for the requester; receipt confirmation remains separate." data-confirm-action="Assign tracking number" data-confirm-variant="warning">
                @csrf <input type="hidden" name="action" value="assign_tracking_number" />
                <div class="field"><label for="tracking-number-{{ $guest->id }}">Tracking number</label><input id="tracking-number-{{ $guest->id }}" name="tracking_number" type="text" required maxlength="120" autocomplete="off" /></div>
                <div class="field"><label for="tracking-note-{{ $guest->id }}">Secretariat note (optional)</label><textarea id="tracking-note-{{ $guest->id }}" name="tracking_note" maxlength="5000"></textarea></div>
                <button type="submit" class="btn btn-primary">Assign tracking number</button>
              </form>
            @endcan
          @endif
          <section class="guest-detail-section" aria-labelledby="guest-review-history-{{ $guest->id }}">
            <h4 id="guest-review-history-{{ $guest->id }}">Review history</h4>
            @if($reviewHistory->isNotEmpty())
              <ol class="ui-history">
                @foreach($reviewHistory as $reviewEvent)
                  <x-ui.history-entry
                    :title="ucfirst(str_replace('_', ' ', $reviewEvent->action))"
                    :time="$reviewEvent->created_at->copy()->timezone('Asia/Manila')->format('M j, Y g:i A').' PHT'"
                    :actor="$reviewEvent->actor?->name ?? 'Former officer'"
                    :note="$reviewEvent->notes" />
                @endforeach
              </ol>
            @else
              <x-ui.empty-state icon="inbox" title="No review history recorded." variant="modal" size="sm" />
            @endif
          </section>
        </section>

        @can('confirmEmail', $guest)
          @if(! $guest->deliveryEligible())
            <section class="guest-detail-section" aria-labelledby="guest-verification-{{ $guest->id }}">
              <h3 id="guest-verification-{{ $guest->id }}">Verification and recipient confirmation</h3>
              <form method="POST" action="{{ route('guest-requests.confirm-email', $guest) }}" class="guest-workflow-form stack" data-confirm data-confirm-title="Record recipient verification?" data-confirm-message="Record verification of {{ $guest->requester_email }} using your notes. This does not send a file or confirm receipt." data-confirm-action="Record verification" data-confirm-variant="warning">
                @csrf
                <div class="field"><label for="confirm-email-{{ $guest->id }}">Re-enter the requester email</label><input id="confirm-email-{{ $guest->id }}" type="email" name="email" required /></div>
                <div class="field"><label for="confirm-notes-{{ $guest->id }}">How was the recipient verified?</label><textarea id="confirm-notes-{{ $guest->id }}" name="notes" required maxlength="5000"></textarea></div>
                <button class="btn btn-outline" type="submit">Record confirmation</button>
              </form>
            </section>
          @endif
        @endcan
      </div>
    </section>
  @endif

  @if($canDeliver)
    <section class="guest-request-modal-panel" id="guest-{{ $guest->id }}-panel-delivery" role="tabpanel" aria-labelledby="guest-{{ $guest->id }}-tab-delivery" data-doc-panel="delivery" tabindex="0" hidden>
      <div class="guest-detail-layout">
        @can('deliver', $guest)
          <section class="guest-detail-section guest-fulfillment" aria-labelledby="guest-fulfillment-{{ $guest->id }}">
            <h3 id="guest-fulfillment-{{ $guest->id }}">Fulfillment and delivery</h3>
            @if($guest->deliveryEligible())
              @php($committeeDocuments = $documents[$guest->committee_key] ?? [])
              @if(count($committeeDocuments))
                <p class="muted">Select an approved committee document. The verified requester receives a private, expiring download link by email and confirms receipt separately.</p>
                <form method="POST" action="{{ route('guest-requests.deliver', $guest) }}" class="guest-workflow-form stack" data-confirm data-confirm-title="Queue document delivery?" data-confirm-message="Queue a private, server-expiring link for the selected approved document to {{ $guest->requester_email }}. Queuing is not delivery or receipt confirmation. Check the authoritative delivery result for the exact expiry." data-confirm-action="Queue delivery" data-confirm-variant="default">
                  @csrf
                  <div class="field"><label for="deliver-doc-{{ $guest->id }}">Approved committee document</label><select id="deliver-doc-{{ $guest->id }}" name="document_id" required><option value="">Select a document</option>@foreach($committeeDocuments as $document)<option value="{{ $document->id }}">{{ $document->title }}</option>@endforeach</select></div>
                  <button type="submit" class="btn btn-primary">Queue delivery</button>
                </form>
              @else
                <x-ui.empty-state icon="documents" title="No approved documents available" description="This committee needs an approved document before delivery can be queued." variant="modal" size="sm" />
              @endif
              <h4>Delivery attempts</h4>
              @if($guest->deliveryAttempts->count())
                <ol class="ui-history">
                  @foreach($guest->deliveryAttempts as $attempt)
                    <x-ui.history-entry :title="ucfirst($attempt->status)" :time="($attempt->sent_at ?? $attempt->failed_at ?? $attempt->queued_at)?->copy()->timezone('Asia/Manila')->format('M j, Y g:i A').(($attempt->sent_at ?? $attempt->failed_at ?? $attempt->queued_at) ? ' PHT' : '')" :note="$attempt->error_message" />
                  @endforeach
                </ol>
              @else
                <x-ui.empty-state icon="timer" title="No delivery attempts yet." description="Attempts appear here after you queue a document." variant="modal" size="sm" />
              @endif
              @foreach($guest->deliveryAttempts->where('status', 'failed') as $failed)
                <form method="POST" action="{{ route('guest-requests.deliver', $guest) }}" class="guest-workflow-form" data-confirm data-confirm-title="Retry failed delivery?" data-confirm-message="Retry failed attempt {{ $failed->id }}. Its previous link will be revoked and a new private link queued for {{ $guest->requester_email }}. Check the new attempt for its outcome; this is not a retry of an uncertain submission." data-confirm-action="Retry delivery" data-confirm-variant="warning">
                  @csrf <input type="hidden" name="document_id" value="{{ $failed->grant->document_id }}" /><input type="hidden" name="retry_attempt_id" value="{{ $failed->id }}" />
                  <button type="submit" class="btn btn-outline">Retry failed delivery (attempt {{ $failed->id }})</button>
                </form>
              @endforeach
            @else
              <x-ui.empty-state icon="lock" title="Delivery unlocks after requester email verification." variant="modal" size="sm" />
            @endif
          </section>
        @endcan
      </div>
    </section>
  @endif

  <section class="guest-request-modal-panel" id="guest-{{ $guest->id }}-panel-activity" role="tabpanel" aria-labelledby="guest-{{ $guest->id }}-tab-activity" data-doc-panel="activity" tabindex="0" hidden>
    <div class="guest-detail-layout">
      <section class="guest-detail-section" aria-labelledby="guest-history-{{ $guest->id }}">
        <h3 id="guest-history-{{ $guest->id }}">Activity and history</h3>
        <ol class="ui-history">
          @forelse($guest->activities as $activity)
            <x-ui.history-entry :title="ucfirst(str_replace('_', ' ', $activity->action))" :time="$activity->created_at->copy()->timezone('Asia/Manila')->format('M j, Y g:i A').' PHT'" :actor="$activity->actor?->name ?? 'Google Forms import'" :state="$activity->from_status.' → '.$activity->to_status" :note="$activity->notes" />
          @empty<li><x-ui.empty-state icon="inbox" title="No activity recorded yet." variant="modal" size="sm" /></li>@endforelse
        </ol>
        @foreach($guest->deliveryGrants as $grant)
          <div class="document-share-row"><span>Downloads {{ $grant->download_count }}/{{ $grant->download_limit }} · {{ $grant->revoked_at ? 'Revoked' : ($grant->expires_at->isPast() ? 'Expired' : 'Active') }}</span><span><x-ui.expiry :value="$grant->expires_at" /></span></div>
          @can('revoke', $guest)
            @if(!$grant->revoked_at)
              <form method="POST" action="{{ route('guest-requests.revoke', [$guest, $grant]) }}" class="guest-workflow-form stack" data-confirm data-confirm-title="Revoke delivery link?" data-confirm-message="The link and its receipt capability stop granting access. Files and history are retained." data-confirm-action="Revoke">@csrf
                <x-actor-password />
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
  </section>
</div>
