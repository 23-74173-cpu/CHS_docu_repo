{{--
  Request detail modal. Variables:
    $req, $prefix ('member'|'admin'), $canDecide,
    $approveDocs (pickable documents for approval),
    $committeeAbbr ([id => abbr]).
  Declined rows show only the neutral outcome + response note — never
  any hint about which documents exist.
--}}
@php
  $restoreRequest = (int) old('request_id') === (int) $req->id;
  $restoreDecision = $restoreRequest && old('decision') === 'approve';
  $restoreWorkflow = $restoreRequest && $errors->any();
@endphp
<x-modal id="reqModal-{{ $req->id }}" title="{{ $req->subject }}" size="large" panel-class="request-detail-modal" data-form-recovery-scope data-confirm-review="fields" data-confirm-record="{{ $req->subject }}">
  <x-slot:header>
    <div class="modal-reference-heading"><span class="modal-heading-icon" aria-hidden="true"><x-icon name="file-text" /></span><div><p class="modal-reference-kicker">{{ ucfirst($req->kind) }}</p><h2 class="uim-modal-title" id="reqModal-{{ $req->id }}-title">{{ $req->subject }}</h2><x-ui.status-badge :status="$req->status" :label="$req->lifecycleLabel()" /></div></div>
    <button type="button" class="uim-modal-close" data-close-modal aria-label="Close request details"><x-icon name="x" /></button>
  </x-slot:header>
  <div class="request-detail-tabs" data-doc-tabs>
    <div class="document-modal-tabs" role="tablist" aria-label="Document request information">
      <button type="button" role="tab" id="req-{{ $req->id }}-tab-overview" aria-selected="{{ $restoreWorkflow ? 'false' : 'true' }}" aria-controls="req-{{ $req->id }}-overview" @if($restoreWorkflow) tabindex="-1" @endif data-doc-tab="overview"><x-icon name="file-text" />Overview</button>
      <button type="button" role="tab" id="req-{{ $req->id }}-tab-workflow" aria-selected="{{ $restoreWorkflow ? 'true' : 'false' }}" aria-controls="req-{{ $req->id }}-workflow" @unless($restoreWorkflow) tabindex="-1" @endunless data-doc-tab="workflow"><x-icon name="network" />Workflow</button>
      @if(($req->requestHistory ?? collect())->isNotEmpty())<button type="button" role="tab" id="req-{{ $req->id }}-tab-activity" aria-selected="false" aria-controls="req-{{ $req->id }}-activity" tabindex="-1" data-doc-tab="activity"><x-icon name="activity" />Activity</button>@endif
    </div>
    <div id="req-{{ $req->id }}-overview" role="tabpanel" aria-labelledby="req-{{ $req->id }}-tab-overview" data-doc-panel="overview" tabindex="0" @if($restoreWorkflow) hidden @endif>
  <p class="muted">The receiving committee reviews the request. If an existing approved document is selected, access is shared after approval. For a new document, the receiving committee prepares it below; it must complete the separate document review and approval before access is shared. Receipt confirmation remains separate.</p>

  <section class="request-summary-section" aria-label="Request summary"><h3><x-icon name="layers" />Request summary</h3>
  <dl class="document-detail-grid">
    <div><dt>Direction</dt><dd><span class="document-committee">{{ $committeeAbbr[$req->from_committee_key] ?? $req->from_committee_key }} → {{ $committeeAbbr[$req->to_committee_key] ?? $req->to_committee_key }}</span></dd></div>
    <div><dt>Filed by</dt><dd>{{ $req->creator?->name ?? 'Former member' }}</dd></div>
    <div><dt>Submitted</dt><dd>{{ $req->created_at->format('M j, Y') }} · {{ $req->created_at->diffForHumans() }}</dd></div>
    @if($req->reference_no)
      <div><dt>Reference</dt><dd>{{ $req->reference_no }}</dd></div>
    @endif
    @if(!$req->isOffer())
      <div><dt>Requested item</dt><dd>{{ $req->requestedItemLabel() }}</dd></div>
    @endif
    @if($req->decided_at)
      <div><dt>Decided by</dt><dd>{{ $req->decider?->name ?? 'Former member' }} · {{ $req->decided_at->diffForHumans() }}</dd></div>
    @endif
  </dl>
  </section>

  @if($req->purpose)
    <div class="document-description-block"><span>Purpose</span><p>{{ $req->purpose }}</p></div>
  @endif
    </div>
    <div id="req-{{ $req->id }}-workflow" role="tabpanel" aria-labelledby="req-{{ $req->id }}-tab-workflow" data-doc-panel="workflow" tabindex="0" @unless($restoreWorkflow) hidden @endunless>

  @if($req->shares->count())
    <div class="document-share-list" style="margin-top:1.1rem">
      @foreach($req->shares as $share)
        <div class="document-share-row">
          <div><span class="document-committee">{{ $committeeAbbr[$share->committee_key] ?? strtoupper($share->committee_key) }}</span><p>{{ $share->expires_at ? 'Expires '.$share->expires_at->format('M j, Y') : 'No expiry' }}</p></div>
          @if($prefix === 'member' && auth()->user()->can('manageGrant', [$req, $share]))
            <form method="POST" action="{{ route('member.requests.grants', [$req, $share]) }}" data-confirm data-confirm-review="grant" data-confirm-record="{{ $req->subject }} / {{ $committeeAbbr[$share->committee_key] ?? $share->committee_key }}" data-confirm-title="Update access?" data-confirm-message="Update this request-sourced committee grant." data-confirm-action="Update access">
              <x-actor-password />
              @csrf
              <label for="grant-days-{{ $share->id }}">Extension (1–30 days from now)</label><input id="grant-days-{{ $share->id }}" type="number" name="days" value="7" min="1" max="30" />
              <button class="btn btn-small" type="submit" name="action" value="extend">Extend</button><button class="btn btn-small btn-danger" type="submit" name="action" value="revoke">Release access</button>
            </form>
          @endif
        </div>
      @endforeach
    </div>
  @endif

  @if($req->response_note)
    <div class="document-description-block"><span>Response</span><p>{{ $req->response_note }}</p></div>
  @endif

  @if($req->isPending() && $canDecide && !$req->isOffer())
    @if($prefix === 'member' && auth()->user()->can('prepare', $req))
      @if($req->fulfillment_document_id)
        <div class="fulfillment-callout" role="status"><strong>Document preparing for this request</strong><p>Open Documents and choose My Queue to review the assigned Committee Member step and the Facilitating Officer decision. Once approved, the document is automatically shared with the requesting committee if it remains available and eligible. The requester confirms receipt separately.</p><a class="btn btn-small btn-outline" href="{{ route('member.documents', ['tab' => 'queue']) }}">Open document queue</a></div>
      @else
        <form method="POST" enctype="multipart/form-data" action="{{ route('member.documents.store') }}" class="document-sharing-form fulfillment-upload">
          @csrf
          <input type="hidden" name="fulfillment_request_id" value="{{ $req->id }}" />
          <div class="fulfillment-callout"><strong>Prepare a new document for this request</strong><p>Upload it here while the request is pending. It will start as a draft and must pass the full document approval workflow before it is shared. Do not upload the final document elsewhere or send a public link.</p></div>
          <div class="field"><label for="prep-title-{{ $req->id }}">Document title</label><input id="prep-title-{{ $req->id }}" type="text" name="title" required maxlength="160" /></div>
          <div class="field"><label for="prep-file-{{ $req->id }}">Document file</label><input id="prep-file-{{ $req->id }}" type="file" name="file" required /></div>
          <button class="btn btn-primary" type="submit">Upload draft for this request</button>
        </form>
      @endif
    @endif
    <h5>Share documents from your committee</h5>
    @if($approveDocs->count())
      <form method="POST" action="{{ route($prefix.'.requests.decide', $req) }}" class="document-sharing-form"
        data-confirm data-confirm-title="Approve and share documents?" data-confirm-message="Share the selected approved documents with {{ $committeeAbbr[$req->from_committee_key] ?? $req->from_committee_key }}. The committee must confirm receipt separately." data-confirm-action="Approve and share" data-confirm-variant="default">
        @csrf
        <div class="document-committee-options">
          @foreach($approveDocs as $d)
            <label><input type="checkbox" name="document_ids[]" value="{{ $d->id }}" {{ $restoreDecision && in_array($d->id, (array) old('document_ids', [])) ? 'checked' : '' }} /><span>{{ $d->title }}</span></label>
          @endforeach
        </div>
        @if($restoreDecision)
          @error('document_ids')
            <p class="muted" role="alert" style="color:var(--danger)">{{ $message }}</p>
          @enderror
        @endif
        <div class="field"><label for="an-{{ $req->id }}">Response note (optional)</label><input id="an-{{ $req->id }}" type="text" name="response_note" value="{{ $restoreDecision ? old('response_note') : '' }}" maxlength="2000" /></div>
        <input type="hidden" name="request_id" value="{{ $req->id }}" />
        <input type="hidden" name="decision" value="approve" />
        <div class="document-form-actions"><button class="btn btn-primary" type="submit"><x-icon name="check" />Approve and share</button></div>
      </form>
    @else
      <x-ui.empty-state icon="documents" title="No eligible documents are available from this committee." description="You can decline the request or contact an administrator." variant="modal" size="sm" />
    @endif
  @endif

  @if($req->isPending() && $canDecide && $req->isOffer())
    <form method="POST" action="{{ route($prefix.'.requests.decide', $req) }}" class="document-sharing-form"
      data-confirm data-confirm-title="Accept offer?" data-confirm-message="The document is shared with your committee." data-confirm-action="Accept offer" data-confirm-variant="default">
      @csrf
      <div class="field"><label for="ao-{{ $req->id }}">Response note (optional)</label><input id="ao-{{ $req->id }}" type="text" name="response_note" maxlength="2000" /></div>
      <input type="hidden" name="decision" value="accept" />
      <div class="document-form-actions"><button class="btn btn-primary" type="submit"><x-icon name="check" />Accept offer</button></div>
    </form>
  @endif

  @if($req->isPending() && $canDecide)
    <form method="POST" action="{{ route($prefix.'.requests.decide', $req) }}" class="document-sharing-form"
      data-confirm data-confirm-title="Decline?" data-confirm-message="The other side sees “Declined” and your reason — nothing else." data-confirm-action="Decline" data-confirm-variant="danger">
      @csrf
      <div class="field"><label for="dn-{{ $req->id }}">Reason (required)</label><input id="dn-{{ $req->id }}" type="text" name="response_note" required minlength="3" maxlength="2000" placeholder="Why is this declined?" /></div>
      @if($restoreRequest && old('decision') === 'decline')
        @error('response_note')
          <p class="muted" role="alert" style="color:var(--danger)">{{ $message }}</p>
        @enderror
      @endif
      <input type="hidden" name="request_id" value="{{ $req->id }}" />
      <input type="hidden" name="decision" value="decline" />
      <div class="document-form-actions"><button class="btn btn-danger" type="submit">Decline</button></div>
    </form>
  @endif

  @if($prefix === 'member' && !$req->fulfilled_at && $req->deliveryAccessible && auth()->user()->can('acknowledge', $req))
    <form method="POST" action="{{ route('member.requests.acknowledge', $req) }}" class="document-sharing-form" data-confirm data-confirm-title="Confirm receipt?" data-confirm-message="Confirm your committee received all delivered documents." data-confirm-action="Confirm receipt">
      @csrf
      <button class="btn btn-primary" type="submit">Confirm receipt</button>
    </form>
  @endif

  @if(auth()->user()->can('cancel', $req))
    <form method="POST" action="{{ route($prefix.'.requests.cancel', $req) }}" class="document-sharing-form"
      data-confirm data-confirm-title="Cancel request?" data-confirm-message="The request is withdrawn." data-confirm-action="Cancel request" data-confirm-variant="danger">
      @csrf
      <div class="document-form-actions"><button class="btn btn-danger" type="submit">Cancel request</button></div>
    </form>
  @endif

  @if($prefix === 'member' && auth()->user()->can('comment', $req))
    <form method="POST" action="{{ route('member.requests.comments', $req) }}" class="document-sharing-form">@csrf
      <label for="request-comment-{{ $req->id }}">Clarification</label><textarea id="request-comment-{{ $req->id }}" name="body" required minlength="3" maxlength="2000"></textarea><button class="btn btn-outline" type="submit">Add comment</button>
    </form>
  @endif
  @if($prefix === 'admin' && auth()->user()->can('recover', $req))
    <form method="POST" action="{{ route('admin.requests.recover', $req) }}" class="document-sharing-form" data-confirm data-confirm-title="Recover request?" data-confirm-message="Reopen this request with an audit reason. No document approval is bypassed." data-confirm-action="Recover request">@csrf
      <label for="recover-{{ $req->id }}">Recovery reason</label><textarea id="recover-{{ $req->id }}" name="reason" required minlength="3" maxlength="2000"></textarea><button class="btn btn-outline" type="submit">Recover request</button>
    </form>
  @endif
    </div>
    @if(($req->requestHistory ?? collect())->isNotEmpty())
    <div id="req-{{ $req->id }}-activity" role="tabpanel" aria-labelledby="req-{{ $req->id }}-tab-activity" data-doc-panel="activity" tabindex="0" hidden>
      <h5>Clarifications and receipt history</h5>
      <ol class="ui-history">
        @foreach($req->requestHistory as $event)
          <x-ui.history-entry :title="str_replace('_', ' ', ucfirst($event->action))" :time="$event->created_at->timezone('Asia/Manila')->format('M j, Y g:i A').' PHT'" :actor="$event->user?->name ?? 'System'" :note="$event->meta['body'] ?? str_replace('_', ' ', $event->action)" />
        @endforeach
      </ol>
    </div>
    @endif
  </div>
</x-modal>
