{{--
  Shared document detail dialog. Authorization decisions are supplied by the
  parent view; this partial only changes presentation and keeps route behavior.
--}}
<x-modal id="docModal-{{ $doc->id }}" title="Document details" wide="true" panel-class="document-modal-panel">
  <div class="document-modal" data-doc-tabs>
    <header class="document-modal-summary">
      <div class="document-file document-file-large" aria-hidden="true"><x-icon name="file" /><span>{{ strtoupper($doc->extension()) }}</span></div>
      <div>
        <h3>{{ $doc->title }}</h3>
        <p>{{ $doc->original_name }} · {{ $doc->formatted_size }}</p>
        <p style="margin-top:.35rem"><x-ui.status-badge :status="$doc->status ?? 'draft'" /></p>
      </div>
      <a class="btn btn-small btn-primary" href="{{ route($prefix.'.documents.download', $doc) }}"><x-icon name="download" />Download</a>
    </header>

    @php($showSharing = ($prefix ?? null) === 'admin' || auth()->user()->can('share', $doc) || auth()->user()->can('revoke', $doc) || (auth()->user()->isMember() && auth()->user()->belongsToCommittee($doc->committee_key) && ! $doc->restricted))
    <div class="document-modal-tabs" role="tablist" aria-label="Document information">
      <button type="button" role="tab" id="doc-{{ $doc->id }}-tab-details" aria-selected="true" aria-controls="doc-{{ $doc->id }}-details" data-doc-tab="details">Details</button>
      @if($showSharing)
      <button type="button" role="tab" id="doc-{{ $doc->id }}-tab-sharing" aria-selected="false" aria-controls="doc-{{ $doc->id }}-sharing" tabindex="-1" data-doc-tab="sharing">
        Sharing
        @if($doc->shares->count())<span>{{ $doc->shares->count() }}</span>@endif
      </button>
      @endif
      @if($showActivity)
        <button type="button" role="tab" id="doc-{{ $doc->id }}-tab-activity" aria-selected="false" aria-controls="doc-{{ $doc->id }}-activity" tabindex="-1" data-doc-tab="activity">Activity</button>
      @endif
    </div>

    <section class="document-modal-panel-content" id="doc-{{ $doc->id }}-details" role="tabpanel" aria-labelledby="doc-{{ $doc->id }}-tab-details" data-doc-panel="details">
      <div class="document-section-head"><div><span>File information</span><h4>Details</h4></div></div>
      <dl class="document-detail-grid">
        <div><dt>Committee</dt><dd><span class="document-committee">{{ $committeeAbbr[$doc->committee_key] ?? strtoupper($doc->committee_key) }}</span></dd></div>
        <div><dt>Uploader</dt><dd class="document-detail-user">@if($doc->uploader)<x-avatar :user="$doc->uploader" size="sm" />@endif{{ $doc->uploaderName() }}</dd></div>
        <div><dt>Uploaded</dt><dd>{{ $doc->created_at->format('M j, Y') }} · {{ $doc->created_at->diffForHumans() }}</dd></div>
        <div><dt>File type</dt><dd>{{ $doc->mime_type }}</dd></div>
        <div><dt>Access</dt><dd>{{ $doc->restricted ? 'Restricted' : 'Standard committee access' }}</dd></div>
        <div><dt>Status</dt><dd><x-ui.status-badge :status="$doc->status ?? 'draft'" /></dd></div>
        <div><dt>Shared with</dt><dd>{{ $doc->shares->count() }} {{ \Illuminate\Support\Str::plural('committee', $doc->shares->count()) }}</dd></div>
      </dl>

      @php($latestFeedback = $doc->relationLoaded('statusHistories') ? $doc->statusHistories->whereNotNull('feedback')->last() : null)
      @if($latestFeedback)
        <div class="document-description-block"><span>Latest workflow feedback</span><p>{{ $latestFeedback->feedback }} <small class="muted">· {{ $latestFeedback->actorName() }}, {{ $latestFeedback->created_at->diffForHumans() }}</small></p></div>
      @endif

      @php($me = auth()->user())
      @php($docStatus = $doc->status ?? 'draft')
      <div class="document-workflow">
        <h5>Approval workflow</h5>
        @if($docStatus === 'draft' || $docStatus === 'revision_required')
          <p class="document-workflow-note">{{ $docStatus === 'draft' ? 'This draft is visible to your committee. Submit it for Project Head review to start approval.' : 'A reviewer asked for changes. Upload nothing new here — edit the file by creating a corrected upload, or resubmit this document once it reflects the feedback.' }}</p>
        @elseif($docStatus === 'pending_review')
          <p class="document-workflow-note">Awaiting Project Head review. The reviewer can forward it for approval or return it with feedback.</p>
        @elseif($docStatus === 'pending_approval')
          <p class="document-workflow-note">Reviewed and awaiting Facilitating Officer approval. Only approved documents can be shared externally.</p>
        @elseif($docStatus === 'approved')
          <p class="document-workflow-note">Approved and shareable. Sharing never changes ownership.</p>
        @elseif($docStatus === 'rejected')
          <p class="document-workflow-note">Rejected and terminal. Create a new draft from this document to try again with fresh file bytes.</p>
        @endif
        <div class="document-workflow-actions">
          @if($me->can('submit', $doc))
            <form method="POST" action="{{ route($prefix.'.documents.transitions', $doc) }}"
              data-confirm
              data-confirm-title="Submit for review?"
              data-confirm-message="A Project Head reviewer is notified. You can no longer edit the status until they act."
              data-confirm-action="Submit for review"
              data-confirm-variant="default">
              @csrf
              <input type="hidden" name="to_status" value="pending_review" />
              <button class="btn btn-small btn-primary" type="submit"><x-icon name="check" />{{ $docStatus === 'revision_required' ? 'Resubmit for review' : 'Submit for review' }}</button>
            </form>
          @endif
          @if($me->can('review', $doc))
            <form method="POST" action="{{ route($prefix.'.documents.transitions', $doc) }}"
              data-confirm
              data-confirm-title="Forward for approval?"
              data-confirm-message="A Facilitating Officer approver is notified."
              data-confirm-action="Forward for approval"
              data-confirm-variant="default">
              @csrf
              <input type="hidden" name="to_status" value="pending_approval" />
              <button class="btn btn-small btn-primary" type="submit"><x-icon name="check" />Approve for forwarding</button>
            </form>
            <form method="POST" action="{{ route($prefix.'.documents.transitions', $doc) }}" class="document-sharing-form"
              data-confirm
              data-confirm-title="Return for revision?"
              data-confirm-message="The uploader sees your feedback and can resubmit."
              data-confirm-action="Return for revision"
              data-confirm-variant="warning">
              @csrf
              <input type="hidden" name="to_status" value="revision_required" />
              <div class="field"><label for="ret-{{ $doc->id }}">Feedback (required)</label><textarea id="ret-{{ $doc->id }}" name="feedback" required minlength="3" maxlength="5000" placeholder="What must change before resubmission?"></textarea></div>
              <div class="document-form-actions"><button class="btn btn-small btn-outline" type="submit">Return for revision</button></div>
            </form>
          @endif
          @if($me->can('decide', $doc))
            <form method="POST" action="{{ route($prefix.'.documents.transitions', $doc) }}"
              data-confirm
              data-confirm-title="Approve document?"
              data-confirm-message="The document becomes shareable. The uploader is notified."
              data-confirm-action="Approve"
              data-confirm-variant="default">
              @csrf
              <input type="hidden" name="to_status" value="approved" />
              <button class="btn btn-small btn-primary" type="submit"><x-icon name="check" />Approve</button>
            </form>
            <form method="POST" action="{{ route($prefix.'.documents.transitions', $doc) }}" class="document-sharing-form"
              data-confirm
              data-confirm-title="Send back to Project Head?"
              data-confirm-message="The document returns to the review stage with your feedback."
              data-confirm-action="Send back to review"
              data-confirm-variant="warning">
              @csrf
              <input type="hidden" name="to_status" value="pending_review" />
              <div class="field"><label for="back-{{ $doc->id }}">Feedback (required)</label><textarea id="back-{{ $doc->id }}" name="feedback" required minlength="3" maxlength="5000" placeholder="What should the reviewer reconsider?"></textarea></div>
              <div class="document-form-actions"><button class="btn btn-small btn-outline" type="submit">Return to Project Head</button></div>
            </form>
            <form method="POST" action="{{ route($prefix.'.documents.transitions', $doc) }}" class="document-sharing-form"
              data-confirm
              data-confirm-title="Reject document?"
              data-confirm-message="Rejection is terminal. The uploader can create a new draft from it."
              data-confirm-action="Reject document"
              data-confirm-variant="danger">
              @csrf
              <input type="hidden" name="to_status" value="rejected" />
              <div class="field"><label for="rej-{{ $doc->id }}">Reason (required)</label><textarea id="rej-{{ $doc->id }}" name="feedback" required minlength="3" maxlength="5000" placeholder="Why is this rejected?"></textarea></div>
              <div class="document-form-actions"><button class="btn btn-small btn-danger" type="submit">Reject</button></div>
            </form>
          @endif
          @if($me->can('copyFromRejected', $doc) && $prefix === 'member')
            <a class="btn btn-small btn-outline" href="{{ route('member.documents', ['tab' => 'draft', 'copy_from' => $doc->id, 'modal' => 'uploadModal']) }}"><x-icon name="plus" />New draft from this</a>
          @endif
        </div>
        @if($me->can('override', $doc))
          <details class="document-override">
            <summary>Adviser emergency override</summary>
            <form method="POST" action="{{ route($prefix.'.documents.transitions', $doc) }}" class="document-sharing-form"
              data-confirm
              data-confirm-title="Record an override?"
              data-confirm-message="Every override needs a reason and is written to the audit trail."
              data-confirm-action="Record override"
              data-confirm-variant="warning">
              @csrf
              <input type="hidden" name="override" value="1" />
              <div class="grid2">
                <div class="field"><label for="ov-{{ $doc->id }}">Target state</label><select id="ov-{{ $doc->id }}" name="to_status" required><option value="">Select a state</option><option value="pending_review">Pending review</option><option value="pending_approval">Pending approval</option><option value="approved">Approved</option><option value="rejected">Rejected</option><option value="revision_required">Revision required</option><option value="draft">Draft</option></select></div>
                <div class="field"><label for="ovr-{{ $doc->id }}">Reason (required)</label><input id="ovr-{{ $doc->id }}" type="text" name="feedback" required minlength="3" maxlength="5000" placeholder="Why is this override needed?" /></div>
              </div>
              <div class="document-form-actions"><button class="btn btn-small btn-outline" type="submit">Record override</button></div>
            </form>
          </details>
        @endif
      </div>

      @if($canEdit)
        <form method="POST" action="{{ route($prefix.'.documents.update', $doc) }}" class="document-edit-form"
          data-confirm
          data-confirm-title="Save document details?"
          data-confirm-message="The title and description are updated for everyone who can see this file."
          data-confirm-action="Save details"
          data-confirm-variant="default">
          @csrf
          @method('PUT')
          <div class="field">
            <label for="t-{{ $doc->id }}">Title</label>
            <input id="t-{{ $doc->id }}" type="text" name="title" value="{{ $doc->title }}" required maxlength="160" />
          </div>
          <div class="field">
            <label for="d-{{ $doc->id }}">Description</label>
            <textarea id="d-{{ $doc->id }}" name="description" maxlength="2000">{{ $doc->description }}</textarea>
          </div>
          @if($prefix === 'admin')
            <label for="r-{{ $doc->id }}" class="document-check">
              <input type="hidden" name="restricted" value="0" />
              <input id="r-{{ $doc->id }}" type="checkbox" name="restricted" value="1" {{ $doc->restricted ? 'checked' : '' }} />
              <span><strong>Restricted document</strong><small>Only administrators can send this file to another committee.</small></span>
            </label>
          @endif
          <div class="document-form-actions"><button class="btn btn-outline" type="submit">Save details</button></div>
        </form>
      @elseif($doc->description)
        <div class="document-description-block"><span>Description</span><p>{{ $doc->description }}</p></div>
      @endif

      @if($canDelete)
        <details class="document-danger">
          <summary>Danger zone</summary>
          <div>
            <p>Deleting this document removes it for every committee and cannot be undone.</p>
            <form method="POST" action="{{ route($prefix.'.documents.destroy', $doc) }}"
              data-confirm
              data-confirm-title="Delete document?"
              data-confirm-message="“{{ str_replace('"', '', $doc->title) }}” is removed for every committee. This cannot be undone."
              data-confirm-action="Delete document"
              data-confirm-variant="danger">
              @csrf
              @method('DELETE')
              <button class="btn btn-small btn-danger" type="submit"><x-icon name="trash" />Delete document</button>
            </form>
          </div>
        </details>
      @endif
    </section>

    @if($showSharing)
    @php($isApprovedDoc = ($doc->status ?? 'draft') === 'approved')
    @php($activeCommitteeShares = $doc->shares->filter(fn ($s) => $s->committee_key && $s->isActive())->map(fn ($s) => $s->committee_key)->all())
    @php($expiredCommitteeShares = $doc->shares->filter(fn ($s) => $s->committee_key && ! $s->isActive())->map(fn ($s) => $s->committee_key)->all())
    @php($revokedCommittees = $doc->relationLoaded('activities') ? $doc->activities->where('action', 'unshared')->map(fn ($a) => $a->meta['from'] ?? $a->meta['to'] ?? null)->filter()->unique()->values()->all() : [])
    @php($activeUserShares = $doc->shares->filter(fn ($s) => $s->isDirect() && $s->isActive())->map(fn ($s) => $s->recipient_user_id)->all())
    @php($expiredUserShares = $doc->shares->filter(fn ($s) => $s->isDirect() && ! $s->isActive())->map(fn ($s) => $s->recipient_user_id)->all())
    @php($revokedUsers = $doc->relationLoaded('activities') ? $doc->activities->where('action', 'unshared')->map(fn ($a) => $a->meta['to_user_id'] ?? null)->filter()->unique()->values()->all() : [])
    <section class="document-modal-panel-content" id="doc-{{ $doc->id }}-sharing" role="tabpanel" aria-labelledby="doc-{{ $doc->id }}-tab-sharing" data-doc-panel="sharing">
      <div class="document-section-head"><div><span>Authorized access</span><h4>Sharing</h4></div><p>Control which committees or executive accounts can view and download this file.</p></div>

      @if(!$isApprovedDoc)
        <div class="document-empty-section">Sharing unlocks after approval. Current status: <x-ui.status-badge :status="$doc->status ?? 'draft'" /> Move the document through review and approval first.</div>
      @endif

      <div class="document-share-list">
        @forelse($doc->shares as $share)
          <div class="document-share-row">
            <div><span class="document-committee">{{ $share->recipient?->name ?? ($committeeAbbr[$share->committee_key] ?? strtoupper((string) $share->committee_key)) }}</span><p>{{ $share->note ?: 'No note provided' }} · {{ $share->expires_at ? 'Expires '.$share->expires_at->format('M j, Y') : 'No expiry' }}@if(!$share->isActive()) · <span class="document-share-state is-expired">Expired</span>@endif</p></div>
            @if($prefix === 'admin')
              <form method="POST" action="{{ $share->isDirect() ? route($prefix.'.documents.shares.user.destroy', [$doc, $share->recipient_user_id]) : route($prefix.'.documents.shares.destroy', [$doc, $share->committee_key]) }}"
                data-confirm
                data-confirm-title="Revoke share?"
                 data-confirm-message="This authorized recipient loses access immediately."
                data-confirm-action="Revoke share"
                data-confirm-variant="danger">
                @csrf
                @method('DELETE')
                <button class="document-text-danger" type="submit">Revoke</button>
              </form>
            @endif
          </div>
        @empty
           <div class="document-empty-section">No direct or committee shares.</div>
        @endforelse
      </div>

      @if($prefix === 'member' && auth()->user()->belongsToCommittee($doc->committee_key) && ! $doc->restricted)
        @if($isApprovedDoc)
        <form method="POST" action="{{ route('member.offers.store', $doc) }}" class="document-sharing-form"
          data-confirm
          data-confirm-title="Offer this document?"
          data-confirm-message="The target committee can accept or decline. Access is shared only on accept."
          data-confirm-action="Send offer"
          data-confirm-variant="default">
          @csrf
          <h5>Offer to a committee</h5>
          <p class="document-workflow-note">If the committee already has active access, the approval completes without a duplicate grant.</p>
          <div class="grid2">
            <div class="field"><label for="o-{{ $doc->id }}">Committee</label><select id="o-{{ $doc->id }}" name="to_committee_key" required><option value="">Select a committee</option>@foreach($shareOptions as $id => $label)<option value="{{ $id }}">{{ $label }}</option>@endforeach</select></div>
            <div class="field"><label for="on-{{ $doc->id }}">Note (optional)</label><input id="on-{{ $doc->id }}" type="text" name="note" maxlength="500" placeholder="Why would they want this?" /></div>
          </div>
          <div class="document-form-actions"><button class="btn btn-outline" type="submit"><x-icon name="share" />Offer document</button></div>
        </form>
        @else
          <div class="document-empty-section">Offers unlock after approval. Current status: <x-ui.status-badge :status="$doc->status ?? 'draft'" /></div>
        @endif
      @endif

      @if($prefix === 'admin' && $isApprovedDoc && (count($shareOptions) > 0 || $executives->count() > 0))
        <form method="POST" action="{{ route($prefix.'.documents.shares.store', $doc) }}" class="document-sharing-form"
          data-confirm
          data-confirm-title="Send document?"
          data-confirm-message="Recipients can view and download, but cannot re-share, edit, or delete."
          data-confirm-action="Send"
          data-confirm-variant="default">
          @csrf
           <h5>Send to authorized recipients</h5>
           @if(count($shareOptions) > 0)<p class="field-hint">Committees</p><div class="document-committee-options">
              @foreach($shareOptions as $id => $label)
                @php($shareState = in_array($id, $activeCommitteeShares, true) ? 'active' : (in_array($id, $expiredCommitteeShares, true) ? 'expired' : (in_array($id, $revokedCommittees, true) ? 'revoked' : 'available')))
               <label @if($shareState === 'active') class="is-disabled" title="Already has access" @endif><input type="checkbox" name="committees[]" value="{{ $id }}" @if($shareState === 'active') disabled @endif /><span>{{ $label }}
                 @if($shareState === 'active') <span class="document-share-state is-active">· Already has access</span>
                 @elseif($shareState === 'expired') <span class="document-share-state is-expired">· Expired — resend</span>
                 @elseif($shareState === 'revoked') <span class="document-share-state">· Revoked — can resend</span>
                 @else <span class="document-share-state is-available">· Available</span>
                 @endif</span></label>
             @endforeach
           </div>@endif
           @if($executives->count() > 0)<p class="field-hint">Executive accounts</p><div class="document-committee-options">
              @foreach($executives as $executive)
                @php($userState = in_array($executive->id, $activeUserShares, true) ? 'active' : (in_array($executive->id, $expiredUserShares, true) ? 'expired' : (in_array($executive->id, $revokedUsers, true) ? 'revoked' : 'available')))
               <label @if($userState === 'active') class="is-disabled" title="Already has access" @endif><input type="checkbox" name="users[]" value="{{ $executive->id }}" @if($userState === 'active') disabled @endif /><span>{{ $executive->name }} ({{ $executive->administrativeTitle() }})
                 @if($userState === 'active') <span class="document-share-state is-active">· Already has access</span>
                 @elseif($userState === 'expired') <span class="document-share-state is-expired">· Expired — resend</span>
                 @elseif($userState === 'revoked') <span class="document-share-state">· Revoked — can resend</span>
                 @else <span class="document-share-state is-available">· Available</span>
                 @endif</span></label>
             @endforeach
           </div>@endif
          <div class="field"><label for="n-{{ $doc->id }}">Note (optional)</label><input id="n-{{ $doc->id }}" type="text" name="note" maxlength="500" placeholder="Why is this relevant to them?" /></div>
          <div class="grid2">
            <div class="field"><label for="e-{{ $doc->id }}">Expiry date</label><input id="e-{{ $doc->id }}" type="date" name="expires_at" min="{{ now()->addDay()->format('Y-m-d') }}" /><p class="field-hint">Defaults to seven days.</p></div>
            <label for="ne-{{ $doc->id }}" class="document-check document-check-compact"><input id="ne-{{ $doc->id }}" type="checkbox" name="no_expiry" value="1" /><span><strong>No expiry</strong><small>Keep access active until revoked.</small></span></label>
          </div>
          <div class="document-form-actions"><button class="btn btn-primary" type="submit"><x-icon name="share" />Send document</button></div>
        </form>
      @endif
    </section>
    @endif

    @if($showActivity)
      <section class="document-modal-panel-content" id="doc-{{ $doc->id }}-activity" role="tabpanel" aria-labelledby="doc-{{ $doc->id }}-tab-activity" data-doc-panel="activity">
        <div class="document-section-head"><div><span>Audit trail</span><h4>Activity</h4></div></div>
        @if($doc->relationLoaded('statusHistories') && $doc->statusHistories->count())
          <div class="document-section-head" style="margin-top:.5rem"><div><span>Status history</span><h4 style="font-size:.95rem">Workflow timeline</h4></div></div>
          <ol class="document-activity-list">
            @foreach($doc->statusHistories as $history)
              <li><span class="document-activity-marker" aria-hidden="true"></span><div><strong>{{ $history->from_status ? ucfirst(str_replace('_', ' ', $history->from_status)).' → ' : '' }}{{ ucfirst(str_replace('_', ' ', $history->to_status)) }}@if($history->is_override) (override)@endif</strong><p>By {{ $history->actorName() }} · {{ $history->created_at->diffForHumans() }}@if($history->feedback) · “{{ $history->feedback }}”@endif</p></div></li>
            @endforeach
          </ol>
        @endif
        <ol class="document-activity-list" @if($doc->relationLoaded('statusHistories') && $doc->statusHistories->count()) style="margin-top:1rem" @endif>
          @forelse($doc->activities as $act)
            <li><span class="document-activity-marker" aria-hidden="true"></span><div><strong>{{ ucfirst($act->action) }}</strong><p>By {{ $act->actorName() }} · {{ $act->created_at->diffForHumans() }}@if($act->action === 'shared' && !empty($act->meta['to'])) · To {{ $committeeAbbr[$act->meta['to']] ?? strtoupper($act->meta['to']) }}@endif</p></div></li>
          @empty
            <li class="document-empty-section">No activity recorded.</li>
          @endforelse
        </ol>
      </section>
    @endif
  </div>
</x-modal>
