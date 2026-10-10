{{--
  Document detail modal. Variables:
    $doc, $prefix ('member'|'admin'), $canShare, $canEdit, $canDelete,
    $showActivity (admins + owning committee only),
    $shareOptions ([id => label], excludes the owning committee),
    $committeeAbbr ([id => abbr]).
  Direct member sharing was removed: cross-committee access flows only
  through requests / offers / admin Send. The share forms below render
  for the admin prefix only.
--}}
<x-modal id="docModal-{{ $doc->id }}" title="{{ $doc->title }}" wide="true">
  <p style="margin-bottom:.5rem">
    <span class="badge">{{ strtoupper($doc->extension()) }}</span>
    <span class="badge badge-muted">{{ $doc->formatted_size }}</span>
    <span class="badge badge-muted">{{ $committeeAbbr[$doc->committee_key] ?? $doc->committee_key }}</span>
  </p>
  @if($doc->description)
    <p class="muted" style="margin-bottom:1rem">{{ $doc->description }}</p>
  @endif
  <dl class="muted" style="font-size:.85rem;display:grid;gap:.25rem;margin-bottom:1rem">
    <div>Uploaded by
      <span style="display:inline-flex;gap:.4rem;align-items:center;vertical-align:middle">
        @if($doc->uploader)<x-avatar :user="$doc->uploader" size="sm" />@endif
        <strong>{{ $doc->uploaderName() }}</strong>
      </span>
      · {{ $doc->created_at->diffForHumans() }}
    </div>
    <div>File: {{ $doc->original_name }} ({{ $doc->mime_type }})</div>
  </dl>

  <div class="actions" style="margin-top:0;margin-bottom:1rem">
    <a class="btn btn-primary" href="{{ route($prefix.'.documents.download', $doc) }}"><x-icon name="download" />Download</a>
  </div>

  @if($canEdit)
    <form method="POST" action="{{ route($prefix.'.documents.update', $doc) }}" style="border-top:1px solid var(--line);padding-top:1rem"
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
      <div class="actions" style="margin-top:0">
        <button class="btn btn-outline" type="submit">Save details</button>
      </div>
    </form>
  @endif

  <div style="border-top:1px solid var(--line);padding-top:1rem;margin-top:1rem">
    <h3 style="font-size:1rem;margin-bottom:.5rem">Shared with</h3>
    @forelse($doc->shares as $share)
      <div style="display:flex;gap:.6rem;align-items:center;justify-content:space-between;padding:.5rem 0;border-top:1px solid var(--line-soft)">
        <div>
          <span class="badge">{{ $committeeAbbr[$share->committee_key] ?? $share->committee_key }}</span>
          @if($share->note)<span class="muted" style="font-size:.82rem"> — {{ $share->note }}</span>@endif
        </div>
        @if($prefix === 'admin')
          <form method="POST" action="{{ route($prefix.'.documents.shares.destroy', [$doc, $share->committee_key]) }}"
            data-confirm
            data-confirm-title="Revoke share?"
            data-confirm-message="The {{ $committeeAbbr[$share->committee_key] ?? $share->committee_key }} committee loses access immediately."
            data-confirm-action="Revoke share"
            data-confirm-variant="danger">
            @csrf
            @method('DELETE')
            <button class="btn btn-danger btn-small btn" type="submit">Revoke</button>
          </form>
        @endif
      </div>
    @empty
      <p class="muted" style="font-size:.85rem">Not shared with any other committee.</p>
    @endforelse

    @if($prefix === 'admin' && count($shareOptions) > 0)
      <form method="POST" action="{{ route($prefix.'.documents.shares.store', $doc) }}" style="margin-top:.75rem"
        data-confirm
        data-confirm-title="Share document?"
        data-confirm-message="Recipients can view and download, but cannot re-share, edit, or delete."
        data-confirm-action="Share"
        data-confirm-variant="default">
        @csrf
        <div class="field">
          <label>Share with committees</label>
          <div style="display:grid;gap:.35rem;max-height:10rem;overflow:auto;border:1px solid var(--line);border-radius:3px;padding:.6rem .8rem">
            @foreach($shareOptions as $id => $label)
              <label style="font-weight:400;display:flex;gap:.5rem;align-items:center;margin:0">
                <input type="checkbox" name="committees[]" value="{{ $id }}" /> {{ $label }}
              </label>
            @endforeach
          </div>
        </div>
        <div class="field">
          <label for="n-{{ $doc->id }}">Note (optional)</label>
          <input id="n-{{ $doc->id }}" type="text" name="note" maxlength="500" placeholder="Why is this relevant to them?" />
        </div>
        <div class="actions" style="margin-top:0">
          <button class="btn btn-outline" type="submit"><x-icon name="share" />Share</button>
        </div>
      </form>
    @endif
  </div>

  @if($showActivity)
    <div style="border-top:1px solid var(--line);padding-top:1rem;margin-top:1rem">
      <h3 style="font-size:1rem;margin-bottom:.5rem">Activity</h3>
      @forelse($doc->activities as $act)
        <div class="muted" style="font-size:.82rem;padding:.3rem 0">
          <strong>{{ ucfirst($act->action) }}</strong> by {{ $act->actorName() }} · {{ $act->created_at->diffForHumans() }}
          @if($act->action === 'shared' && !empty($act->meta['to']))→ {{ $committeeAbbr[$act->meta['to']] ?? $act->meta['to'] }}@endif
        </div>
      @empty
        <p class="muted" style="font-size:.82rem">No activity recorded.</p>
      @endforelse
    </div>
  @endif

  @if($canDelete)
    <form method="POST" action="{{ route($prefix.'.documents.destroy', $doc) }}" style="border-top:1px solid var(--line);padding-top:1rem;margin-top:1rem"
      data-confirm
      data-confirm-title="Delete document?"
      data-confirm-message="“{{ $doc->title }}” is removed for every committee. This cannot be undone."
      data-confirm-action="Delete document"
      data-confirm-variant="danger">
      @csrf
      @method('DELETE')
      <button class="btn btn-danger" type="submit"><x-icon name="trash" />Delete document</button>
    </form>
  @endif
</x-modal>
