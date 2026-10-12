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
      </div>
      <a class="btn btn-small btn-primary" href="{{ route($prefix.'.documents.download', $doc) }}"><x-icon name="download" />Download</a>
    </header>

    <div class="document-modal-tabs" role="tablist" aria-label="Document information">
      <button type="button" role="tab" id="doc-{{ $doc->id }}-tab-details" aria-selected="true" aria-controls="doc-{{ $doc->id }}-details" data-doc-tab="details">Details</button>
      <button type="button" role="tab" id="doc-{{ $doc->id }}-tab-sharing" aria-selected="false" aria-controls="doc-{{ $doc->id }}-sharing" tabindex="-1" data-doc-tab="sharing">
        Sharing
        @if($doc->shares->count())<span>{{ $doc->shares->count() }}</span>@endif
      </button>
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
        <div><dt>Shared with</dt><dd>{{ $doc->shares->count() }} {{ \Illuminate\Support\Str::plural('committee', $doc->shares->count()) }}</dd></div>
      </dl>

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

    <section class="document-modal-panel-content" id="doc-{{ $doc->id }}-sharing" role="tabpanel" aria-labelledby="doc-{{ $doc->id }}-tab-sharing" data-doc-panel="sharing">
      <div class="document-section-head"><div><span>Authorized access</span><h4>Sharing</h4></div><p>Control which committees or executive accounts can view and download this file.</p></div>

      <div class="document-share-list">
        @forelse($doc->shares as $share)
          <div class="document-share-row">
            <div><span class="document-committee">{{ $share->recipient?->name ?? ($committeeAbbr[$share->committee_key] ?? strtoupper((string) $share->committee_key)) }}</span><p>{{ $share->note ?: 'No note provided' }} · {{ $share->expires_at ? 'Expires '.$share->expires_at->format('M j, Y') : 'No expiry' }}</p></div>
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
        <form method="POST" action="{{ route('member.offers.store', $doc) }}" class="document-sharing-form"
          data-confirm
          data-confirm-title="Offer this document?"
          data-confirm-message="The target committee can accept or decline. Access is shared only on accept."
          data-confirm-action="Send offer"
          data-confirm-variant="default">
          @csrf
          <h5>Offer to a committee</h5>
          <div class="grid2">
            <div class="field"><label for="o-{{ $doc->id }}">Committee</label><select id="o-{{ $doc->id }}" name="to_committee_key" required><option value="">Select a committee</option>@foreach($shareOptions as $id => $label)<option value="{{ $id }}">{{ $label }}</option>@endforeach</select></div>
            <div class="field"><label for="on-{{ $doc->id }}">Note (optional)</label><input id="on-{{ $doc->id }}" type="text" name="note" maxlength="500" placeholder="Why would they want this?" /></div>
          </div>
          <div class="document-form-actions"><button class="btn btn-outline" type="submit"><x-icon name="share" />Offer document</button></div>
        </form>
      @endif

      @if($prefix === 'admin' && (count($shareOptions) > 0 || $executives->count() > 0))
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
               <label><input type="checkbox" name="committees[]" value="{{ $id }}" /><span>{{ $label }}</span></label>
             @endforeach
           </div>@endif
           @if($executives->count() > 0)<p class="field-hint">Executive accounts</p><div class="document-committee-options">
             @foreach($executives as $executive)
               <label><input type="checkbox" name="users[]" value="{{ $executive->id }}" /><span>{{ $executive->name }} ({{ $executive->administrativeTitle() }})</span></label>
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

    @if($showActivity)
      <section class="document-modal-panel-content" id="doc-{{ $doc->id }}-activity" role="tabpanel" aria-labelledby="doc-{{ $doc->id }}-tab-activity" data-doc-panel="activity">
        <div class="document-section-head"><div><span>Audit trail</span><h4>Activity</h4></div></div>
        <ol class="document-activity-list">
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
