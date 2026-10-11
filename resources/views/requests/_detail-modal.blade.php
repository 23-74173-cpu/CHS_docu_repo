{{--
  Request detail modal. Variables:
    $req, $prefix ('member'|'admin'), $canDecide,
    $approveDocs (pickable documents for approval),
    $committeeAbbr ([id => abbr]).
  Declined rows show only the neutral outcome + response note — never
  any hint about which documents exist.
--}}
<x-modal id="reqModal-{{ $req->id }}" title="{{ $req->subject }}" wide="true">
  <div class="document-section-head">
    <div><span>{{ ucfirst($req->kind) }}</span><h4>{{ $req->subject }}</h4></div>
    <p class="request-status is-{{ $req->status }}">{{ ucfirst($req->status) }}</p>
  </div>

  <dl class="document-detail-grid">
    <div><dt>Direction</dt><dd><span class="document-committee">{{ $committeeAbbr[$req->from_committee_key] ?? $req->from_committee_key }} → {{ $committeeAbbr[$req->to_committee_key] ?? $req->to_committee_key }}</span></dd></div>
    <div><dt>Filed by</dt><dd>{{ $req->creator?->name ?? 'Former member' }}</dd></div>
    <div><dt>Submitted</dt><dd>{{ $req->created_at->format('M j, Y') }} · {{ $req->created_at->diffForHumans() }}</dd></div>
    @if($req->reference_no)
      <div><dt>Reference</dt><dd>{{ $req->reference_no }}</dd></div>
    @endif
    @if($req->decided_at)
      <div><dt>Decided by</dt><dd>{{ $req->decider?->name ?? 'Former member' }} · {{ $req->decided_at->diffForHumans() }}</dd></div>
    @endif
  </dl>

  @if($req->purpose)
    <div class="document-description-block"><span>Purpose</span><p>{{ $req->purpose }}</p></div>
  @endif

  @if($req->shares->count())
    <div class="document-share-list" style="margin-top:1.1rem">
      @foreach($req->shares as $share)
        <div class="document-share-row">
          <div><span class="document-committee">{{ $committeeAbbr[$share->committee_key] ?? strtoupper($share->committee_key) }}</span><p>{{ $share->expires_at ? 'Expires '.$share->expires_at->format('M j, Y') : 'No expiry' }}</p></div>
        </div>
      @endforeach
    </div>
  @endif

  @if($req->response_note)
    <div class="document-description-block"><span>Response</span><p>{{ $req->response_note }}</p></div>
  @endif

  @if($req->isPending() && $canDecide && !$req->isOffer())
    <form method="POST" action="{{ route($prefix.'.requests.decide', $req) }}" class="document-sharing-form"
      data-confirm data-confirm-title="Approve request?" data-confirm-message="The chosen documents are shared with the requesting committee." data-confirm-action="Approve and share" data-confirm-variant="default">
      @csrf
      <h5>Share documents from your committee</h5>
      @if($approveDocs->count())
        <div class="document-committee-options">
          @foreach($approveDocs as $d)
            <label><input type="checkbox" name="document_ids[]" value="{{ $d->id }}" /><span>{{ $d->title }}</span></label>
          @endforeach
        </div>
      @else
        <div class="document-empty-section">No shareable documents in scope.</div>
      @endif
      <div class="field"><label for="an-{{ $req->id }}">Response note (optional)</label><input id="an-{{ $req->id }}" type="text" name="response_note" maxlength="2000" /></div>
      <input type="hidden" name="decision" value="approve" />
      <div class="document-form-actions"><button class="btn btn-primary" type="submit"><x-icon name="check" />Approve and share</button></div>
    </form>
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
      data-confirm data-confirm-title="Decline?" data-confirm-message="The other side sees “Declined” and your note — nothing else." data-confirm-action="Decline" data-confirm-variant="danger">
      @csrf
      <div class="field"><label for="dn-{{ $req->id }}">Response note (optional)</label><input id="dn-{{ $req->id }}" type="text" name="response_note" maxlength="2000" /></div>
      <input type="hidden" name="decision" value="decline" />
      <div class="document-form-actions"><button class="btn btn-danger" type="submit">Decline</button></div>
    </form>
  @endif

  @if($req->isPending() && (int) $req->created_by === (int) auth()->id())
    <form method="POST" action="{{ route($prefix.'.requests.cancel', $req) }}" class="document-sharing-form"
      data-confirm data-confirm-title="Cancel request?" data-confirm-message="The request is withdrawn." data-confirm-action="Cancel request" data-confirm-variant="danger">
      @csrf
      <div class="document-form-actions"><button class="btn btn-danger" type="submit">Cancel request</button></div>
    </form>
  @endif
</x-modal>
