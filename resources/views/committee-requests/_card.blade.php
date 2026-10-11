@php
  $abbr = $committeeAbbr[$req->committee_key] ?? strtoupper($req->committee_key);
  $canMemberDecide = $prefix === 'member'
    && $req->isPending()
    && auth()->user()->belongsToCommittee($req->committee_key)
    && (int) $req->created_by !== (int) auth()->id();
  $canAdminDecide = $prefix === 'admin' && $req->isPending();
  $canDecide = $canMemberDecide || $canAdminDecide;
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
  </dl>

  <div class="document-actions">
    @if(isset($req->payload['attachment']['path']))
      <a class="btn btn-small btn-quiet" href="{{ route($prefix.'.committee-requests.attachment', $req) }}">Supporting document</a>
    @endif
    @if($canDecide)
      <form method="POST" action="{{ route($prefix.'.committee-requests.decide', $req) }}"
        data-confirm
        data-confirm-title="Approve request?"
        data-confirm-message="The submitter is notified of your decision."
        data-confirm-action="Approve"
        data-confirm-variant="default">
        @csrf
        <input type="hidden" name="status" value="approved" />
        <button class="btn btn-small btn-primary" type="submit">Approve</button>
      </form>
      <form method="POST" action="{{ route($prefix.'.committee-requests.decide', $req) }}"
        data-confirm
        data-confirm-title="Decline request?"
        data-confirm-message="The submitter sees “Declined” and your note — nothing else."
        data-confirm-action="Decline"
        data-confirm-variant="danger">
        @csrf
        <input type="hidden" name="status" value="declined" />
        <button class="btn btn-small btn-danger" type="submit">Decline</button>
      </form>
    @endif
    @if($prefix === 'admin' && $req->committee_key === 'cads')
      <form method="POST" action="{{ route($prefix.'.committee-requests.remarks.update', $req) }}" class="request-remarks-form">
        @csrf
        @method('PUT')
        <label for="remarks-{{ $req->id }}">Secretariat-only remarks</label>
        <textarea id="remarks-{{ $req->id }}" name="secretariat_remarks" rows="2" maxlength="5000" placeholder="Visible to the secretariat only">{{ $req->secretariat_remarks }}</textarea>
        <button class="btn btn-small btn-outline" type="submit">Save remarks</button>
      </form>
    @endif
  </div>
</article>
