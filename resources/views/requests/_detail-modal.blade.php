{{--
  Request detail modal. Variables:
    $req, $prefix ('member'|'admin'), $canDecide,
    $approveDocs (pickable documents for approval),
    $committeeAbbr ([id => abbr]).
  Declined rows show only the neutral outcome + response note — never
  any hint about which documents exist.
--}}
<x-modal id="reqModal-{{ $req->id }}" title="{{ $req->subject }}" wide="true">
  <p style="margin-bottom:.5rem">
    <span class="badge">{{ ucfirst($req->kind) }}</span>
    <span class="badge {{ $req->status === 'pending' ? '' : 'badge-muted' }}">{{ ucfirst($req->status) }}</span>
    <span class="badge badge-muted">{{ $committeeAbbr[$req->from_committee_key] ?? $req->from_committee_key }} → {{ $committeeAbbr[$req->to_committee_key] ?? $req->to_committee_key }}</span>
  </p>
  @if($req->reference_no)
    <p class="muted" style="font-size:.85rem">Ref: {{ $req->reference_no }}</p>
  @endif
  <p class="muted" style="margin:.5rem 0 1rem">{{ $req->purpose }}</p>

  <div style="border-top:1px solid var(--line);padding-top:1rem">
    <h3 style="font-size:1rem;margin-bottom:.5rem">Timeline</h3>
    <div class="muted" style="font-size:.85rem;display:grid;gap:.3rem">
      <div>Filed by <strong>{{ $req->creator?->name ?? 'Former member' }}</strong> · {{ $req->created_at->diffForHumans() }}</div>
      @if($req->decided_at)
        <div>Decided by <strong>{{ $req->decider?->name ?? 'Former member' }}</strong> · {{ $req->decided_at->diffForHumans() }}</div>
      @endif
      @foreach($req->shares as $share)
        <div>Shared with <strong>{{ $committeeAbbr[$share->committee_key] ?? $share->committee_key }}</strong>{{ $share->expires_at ? ' · expires '.$share->expires_at->format('M j, Y') : ' · no expiry' }}</div>
      @endforeach
    </div>
    @if($req->response_note)
      <p class="muted" style="font-size:.85rem;margin-top:.5rem">Response: {{ $req->response_note }}</p>
    @endif
  </div>

  @if($req->isPending() && $canDecide && !$req->isOffer())
    <form method="POST" action="{{ route($prefix.'.requests.decide', $req) }}" style="border-top:1px solid var(--line);padding-top:1rem;margin-top:1rem"
      data-confirm data-confirm-title="Approve request?" data-confirm-message="The chosen documents are shared with the requesting committee." data-confirm-action="Approve and share" data-confirm-variant="default">
      @csrf
      <div class="field">
        <label>Share these documents from your committee</label>
        @if($approveDocs->count())
          <div style="display:grid;gap:.35rem;max-height:10rem;overflow:auto;border:1px solid var(--line);border-radius:3px;padding:.6rem .8rem">
            @foreach($approveDocs as $d)
              <label style="font-weight:400;display:flex;gap:.5rem;align-items:center;margin:0">
                <input type="checkbox" name="document_ids[]" value="{{ $d->id }}" /> {{ $d->title }}
              </label>
            @endforeach
          </div>
        @else
          <p class="muted" style="font-size:.85rem">No shareable documents in scope.</p>
        @endif
      </div>
      <div class="field">
        <label for="an-{{ $req->id }}">Response note (optional)</label>
        <input id="an-{{ $req->id }}" type="text" name="response_note" maxlength="2000" />
      </div>
      <input type="hidden" name="decision" value="approve" />
      <div class="actions" style="margin-top:0">
        <button class="btn btn-primary" type="submit"><x-icon name="check" />Approve and share</button>
      </div>
    </form>
  @endif

  @if($req->isPending() && $canDecide && $req->isOffer())
    <form method="POST" action="{{ route($prefix.'.requests.decide', $req) }}" style="border-top:1px solid var(--line);padding-top:1rem;margin-top:1rem"
      data-confirm data-confirm-title="Accept offer?" data-confirm-message="The document is shared with your committee." data-confirm-action="Accept offer" data-confirm-variant="default">
      @csrf
      <div class="field">
        <label for="ao-{{ $req->id }}">Response note (optional)</label>
        <input id="ao-{{ $req->id }}" type="text" name="response_note" maxlength="2000" />
      </div>
      <input type="hidden" name="decision" value="accept" />
      <div class="actions" style="margin-top:0">
        <button class="btn btn-primary" type="submit"><x-icon name="check" />Accept offer</button>
      </div>
    </form>
  @endif

  @if($req->isPending() && $canDecide)
    <form method="POST" action="{{ route($prefix.'.requests.decide', $req) }}" style="border-top:1px solid var(--line);padding-top:1rem;margin-top:1rem"
      data-confirm data-confirm-title="Decline?" data-confirm-message="The other side sees “Declined” and your note — nothing else." data-confirm-action="Decline" data-confirm-variant="danger">
      @csrf
      <div class="field">
        <label for="dn-{{ $req->id }}">Response note (optional)</label>
        <input id="dn-{{ $req->id }}" type="text" name="response_note" maxlength="2000" />
      </div>
      <input type="hidden" name="decision" value="decline" />
      <div class="actions" style="margin-top:0">
        <button class="btn btn-danger" type="submit">Decline</button>
      </div>
    </form>
  @endif

  @if($req->isPending() && (int) $req->created_by === (int) auth()->id())
    <form method="POST" action="{{ route($prefix.'.requests.cancel', $req) }}" style="border-top:1px solid var(--line);padding-top:1rem;margin-top:1rem"
      data-confirm data-confirm-title="Cancel request?" data-confirm-message="The request is withdrawn." data-confirm-action="Cancel request" data-confirm-variant="danger">
      @csrf
      <button class="btn btn-danger" type="submit">Cancel request</button>
    </form>
  @endif
</x-modal>
