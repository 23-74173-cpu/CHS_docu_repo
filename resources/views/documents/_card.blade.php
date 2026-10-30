@php
  $share = $share ?? null;
  $personalMode = $personalMode ?? false;
  $hasPersonalPlacement = $hasPersonalPlacement ?? false;
  $personalFolderId = $personalFolderId ?? null;
  $personalRootId = $personalRootId ?? null;
  $tab = $tab ?? null;
  $shareSources = [
    'admin' => 'Sent by administrator',
    'committee_request' => 'Approved request',
    'committee_offer' => 'Shared by committee',
  ];
@endphp
<article class="document-card">
  <div class="document-file" aria-hidden="true">
    <x-icon name="file" />
    <span>{{ strtoupper($doc->extension()) }}</span>
  </div>

  <div class="document-summary">
    <h2 class="document-title">{{ $doc->title }}</h2>
    @if($doc->description)
      <p class="document-description">{{ \Illuminate\Support\Str::limit($doc->description, 120) }}</p>
    @endif
    <div class="document-labels">
      <span class="document-committee">{{ $committeeAbbr[$doc->committee_key] ?? strtoupper($doc->committee_key) }}</span>
      <x-ui.status-badge :status="$doc->status ?? 'draft'" />
      @if($doc->restricted)<span class="document-status">Restricted</span>@endif
      @if($doc->shares->count())<span class="document-status">Shared with {{ $doc->shares->count() }}</span>@endif
    </div>
    @if($share)
      <p class="document-share-note">
        {{ $shareSources[$share->source] ?? 'Shared' }} from {{ $committeeAbbr[$doc->committee_key] ?? strtoupper($doc->committee_key) }}
        @if($share->note) · “{{ $share->note }}”@endif
      </p>
    @endif
  </div>

  <dl class="document-meta">
    <div class="document-uploader">
      <dt>Uploader</dt>
      <dd>@if($doc->uploader)<x-avatar :user="$doc->uploader" size="sm" />@endif<span>{{ $doc->uploaderName() }}</span></dd>
    </div>
    <div><dt>Size</dt><dd>{{ $doc->formatted_size }}</dd></div>
    <div><dt>Uploaded</dt><dd>{{ $doc->created_at->diffForHumans() }}</dd></div>
    @if($share)
      <div><dt>Access</dt><dd>{{ $share->expires_at ? 'Until '.$share->expires_at->format('M j, Y') : 'No expiry' }}</dd></div>
    @endif
  </dl>

  <div class="document-actions">
    <a class="btn btn-small btn-primary" title="Download {{ $doc->title }}" href="{{ route($prefix.'.documents.download', $doc) }}"><x-icon name="download" />Download</a>
    <button type="button" class="btn btn-small btn-quiet" data-open-modal="docModal-{{ $doc->id }}" data-doc-open-tab="details">Details</button>
    @if($canShare)
      <button type="button" class="document-share-action" data-open-modal="docModal-{{ $doc->id }}" data-doc-open-tab="sharing"><x-icon name="share" />Share</button>
    @endif
    @if($prefix === 'member' && $personalMode && $personalFolderId !== null)
      @if($personalFolderId && $personalFolderId !== $personalRootId && $hasPersonalPlacement)
        <form method="POST" action="{{ route('member.documents.placements.destroy', $doc) }}">
          @csrf @method('DELETE')
          <input type="hidden" name="folder" value="{{ $personalFolderId }}" />
          <input type="hidden" name="tab" value="{{ $tab ?? '' }}" />
          <button class="btn btn-small btn-outline" type="submit">Remove from folder</button>
        </form>
      @elseif(!$hasPersonalPlacement)
        <form method="POST" action="{{ route('member.documents.placements.store', $doc) }}">
          @csrf
          <input type="hidden" name="folder_id" value="{{ $personalRoot->id ?? '' }}" />
          <input type="hidden" name="tab" value="{{ $tab ?? '' }}" />
          <button class="btn btn-small btn-outline" type="submit">Place in my folders</button>
        </form>
      @endif
    @endif
  </div>
</article>
