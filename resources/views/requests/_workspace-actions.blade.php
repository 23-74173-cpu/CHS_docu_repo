@php
  $restoreRequest = (int) old('request_id') === (int) $req->id;
  $restoreDecision = $restoreRequest && old('decision') === 'approve';
@endphp
<div class="request-workspace-action-stack" data-form-recovery-scope data-confirm-review="fields" data-confirm-record="{{ $req->subject }}">
  @if($req->shares->count())
    <section class="request-workspace-panel" aria-labelledby="request-access-{{ $req->id }}">
      <h3 id="request-access-{{ $req->id }}">Current access grants</h3>
      <div class="request-workspace-grants">
        @foreach($req->shares as $share)
          <div class="document-share-row">
            <div><span class="document-committee">{{ $committeeAbbr[$share->committee_key] ?? strtoupper($share->committee_key) }}</span><p>{{ $share->expires_at ? 'Expires '.$share->expires_at->format('M j, Y') : 'No expiry' }}</p></div>
            @if($prefix === 'member' && auth()->user()->can('manageGrant', [$req, $share]))
              <form method="POST" action="{{ route('member.requests.grants', [$req, $share]) }}" data-confirm data-confirm-review="grant" data-confirm-record="{{ $req->subject }} / {{ $committeeAbbr[$share->committee_key] ?? $share->committee_key }}" data-confirm-title="Update access?" data-confirm-message="Update this request-sourced committee grant." data-confirm-action="Update access">
                <x-actor-password />
                @csrf
                <label for="grant-days-{{ $share->id }}">Extension (1–30 days from now)</label>
                <input id="grant-days-{{ $share->id }}" type="number" name="days" value="7" min="1" max="30" />
                <button class="btn btn-small" type="submit" name="action" value="extend">Extend</button>
                <button class="btn btn-small btn-danger" type="submit" name="action" value="revoke">Release access</button>
              </form>
            @endif
          </div>
        @endforeach
      </div>
    </section>
  @endif

  @if($req->response_note)
    <section class="request-workspace-panel"><h3>Response</h3><p>{{ $req->response_note }}</p></section>
  @endif

  @if($req->isPending() && $canDecide && !$req->isOffer())
    @if($prefix === 'member' && auth()->user()->can('prepare', $req))
      @if($req->fulfillment_document_id)
        <div class="fulfillment-callout" role="status"><strong>Document preparing for this request</strong><p>Open Documents and choose My Queue to review the assigned Committee Member step and the Facilitating Officer decision. Once approved, the document is automatically shared with the requesting committee if it remains available and eligible. The requester confirms receipt separately.</p><a class="btn btn-small btn-outline" href="{{ route('member.documents', ['tab' => 'queue']) }}">Open document queue</a></div>
      @else
        <form method="POST" enctype="multipart/form-data" action="{{ route('member.documents.store') }}" class="document-sharing-form fulfillment-upload">
          @csrf
          <input type="hidden" name="fulfillment_request_id" value="{{ $req->id }}" />
          <div class="fulfillment-callout"><strong>Prepare a new document for this request</strong><p>Upload it here while the request is pending. It will start as a draft and must pass the separate document approval workflow before access is shared.</p></div>
          <div class="field"><label for="prep-title-{{ $req->id }}">Document title</label><input id="prep-title-{{ $req->id }}" type="text" name="title" required maxlength="160" data-character-count /></div>
          <div class="field"><label for="prep-file-{{ $req->id }}">Document file</label><input id="prep-file-{{ $req->id }}" type="file" name="file" required /></div>
          <button class="btn btn-primary" type="submit">Upload draft for this request</button>
        </form>
      @endif
    @endif

    <section class="request-workspace-panel" aria-labelledby="request-decision-{{ $req->id }}">
      <h3 id="request-decision-{{ $req->id }}">Approve and share</h3>
      @if($approveDocs->count())
        <form method="POST" action="{{ route($prefix.'.requests.decide', $req) }}" class="document-sharing-form" data-confirm data-confirm-title="Approve and share documents?" data-confirm-message="Share the selected approved documents with {{ $committeeAbbr[$req->from_committee_key] ?? $req->from_committee_key }}. The committee must confirm receipt separately." data-confirm-action="Approve and share" data-confirm-variant="default">
          @csrf
          <div class="document-committee-options">
            @foreach($approveDocs as $document)
              <label><input type="checkbox" name="document_ids[]" value="{{ $document->id }}" @checked($restoreDecision && in_array($document->id, (array) old('document_ids', []))) /><span>{{ $document->title }}</span></label>
            @endforeach
          </div>
          @error('document_ids')<p class="field-error" role="alert">{{ $message }}</p>@enderror
          <div class="field"><label for="approve-note-{{ $req->id }}">Response note (optional)</label><input id="approve-note-{{ $req->id }}" type="text" name="response_note" value="{{ $restoreDecision ? old('response_note') : '' }}" maxlength="2000" data-character-count /></div>
          <input type="hidden" name="request_id" value="{{ $req->id }}" />
          <input type="hidden" name="decision" value="approve" />
          <button class="btn btn-primary" type="submit">Approve and share</button>
        </form>
      @else
        <x-ui.empty-state icon="documents" title="No eligible documents are available from this committee." description="You can decline the request or contact an administrator." variant="section" size="sm" />
      @endif
    </section>
  @endif

  @if($req->isPending() && $canDecide && $req->isOffer())
    <section class="request-workspace-panel" aria-labelledby="offer-decision-{{ $req->id }}">
      <h3 id="offer-decision-{{ $req->id }}">Accept offer</h3>
      <form method="POST" action="{{ route($prefix.'.requests.decide', $req) }}" class="document-sharing-form" data-confirm data-confirm-title="Accept offer?" data-confirm-message="The document is shared with your committee." data-confirm-action="Accept offer" data-confirm-variant="default">
        @csrf
        <div class="field"><label for="offer-note-{{ $req->id }}">Response note (optional)</label><input id="offer-note-{{ $req->id }}" type="text" name="response_note" maxlength="2000" data-character-count /></div>
        <input type="hidden" name="decision" value="accept" />
        <button class="btn btn-primary" type="submit">Accept offer</button>
      </form>
    </section>
  @endif

  @if($req->isPending() && $canDecide)
    <section class="request-workspace-panel" aria-labelledby="decline-request-{{ $req->id }}">
      <h3 id="decline-request-{{ $req->id }}">Decline</h3>
      <form method="POST" action="{{ route($prefix.'.requests.decide', $req) }}" class="document-sharing-form" data-confirm data-confirm-title="Decline?" data-confirm-message="The other side sees “Declined” and your reason — nothing else." data-confirm-action="Decline" data-confirm-variant="danger">
        @csrf
        <div class="field"><label for="decline-note-{{ $req->id }}">Reason (required)</label><input id="decline-note-{{ $req->id }}" type="text" name="response_note" value="{{ $restoreRequest && old('decision') === 'decline' ? old('response_note') : '' }}" required minlength="3" maxlength="2000" data-character-count /></div>
        @error('response_note')<p class="field-error" role="alert">{{ $message }}</p>@enderror
        <input type="hidden" name="request_id" value="{{ $req->id }}" />
        <input type="hidden" name="decision" value="decline" />
        <button class="btn btn-danger" type="submit">Decline</button>
      </form>
    </section>
  @endif

  @if($prefix === 'member' && !$req->fulfilled_at && $req->deliveryAccessible && auth()->user()->can('acknowledge', $req))
    <form method="POST" action="{{ route('member.requests.acknowledge', $req) }}" class="request-workspace-panel document-sharing-form" data-confirm data-confirm-title="Confirm receipt?" data-confirm-message="Confirm your committee received all delivered documents." data-confirm-action="Confirm receipt">
      @csrf
      <h3>Confirm receipt</h3>
      <button class="btn btn-primary" type="submit">Confirm receipt</button>
    </form>
  @endif

  @if(auth()->user()->can('cancel', $req))
    <form method="POST" action="{{ route($prefix.'.requests.cancel', $req) }}" class="request-workspace-panel document-sharing-form" data-confirm data-confirm-title="Cancel request?" data-confirm-message="The request is withdrawn." data-confirm-action="Cancel request" data-confirm-variant="danger">
      @csrf
      <h3>Cancel request</h3>
      <button class="btn btn-danger" type="submit">Cancel request</button>
    </form>
  @endif

  @if($prefix === 'member' && auth()->user()->can('comment', $req))
    <form method="POST" action="{{ route('member.requests.comments', $req) }}" class="request-workspace-panel document-sharing-form">
      @csrf
      <h3>Clarification</h3>
      <div class="field"><label for="request-comment-{{ $req->id }}">Add a clarification</label><textarea id="request-comment-{{ $req->id }}" name="body" required minlength="3" maxlength="2000" data-character-count></textarea></div>
      <button class="btn btn-outline" type="submit">Add clarification</button>
    </form>
  @endif

  @if($prefix === 'admin' && auth()->user()->can('recover', $req))
    <form method="POST" action="{{ route('admin.requests.recover', $req) }}" class="request-workspace-panel document-sharing-form" data-confirm data-confirm-title="Recover request?" data-confirm-message="Reopen this request with an audit reason. No document approval is bypassed." data-confirm-action="Recover request">
      @csrf
      <h3>Administrative recovery</h3>
      <div class="field"><label for="recover-{{ $req->id }}">Recovery reason</label><textarea id="recover-{{ $req->id }}" name="reason" required minlength="3" maxlength="2000" data-character-count></textarea></div>
      <button class="btn btn-outline" type="submit">Recover request</button>
    </form>
  @endif
</div>
