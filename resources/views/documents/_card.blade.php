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
@if(request()->query('view', 'grid') === 'list')
@include('documents._list-row', ['kind' => 'document', 'item' => $doc])
@else
<article class="document-card docGrid__card explorer-entry" data-explorer-item data-explorer-entry data-entry-kind="document" data-document-id="{{ $doc->id }}" data-document-move-url="{{ route($prefix.'.documents.move', $doc) }}" data-from-folder-id="{{ $doc->folder_id }}" data-document-drop-allowed="{{ $currentFolder && !$currentFolder->isPersonal() && auth()->user()->can('update', $doc) && auth()->user()->can('acceptDocument', $currentFolder) && $doc->committee_key === $currentFolder->committee_key ? 'true' : 'false' }}" draggable="{{ $canEdit ? 'true' : 'false' }}" tabindex="0" data-selected="false" aria-haspopup="menu" aria-label="{{ $doc->title }}, {{ strtoupper($doc->extension()) }}, {{ $doc->formatted_size }}" data-document-title="{{ $doc->title }}" data-document-type="{{ strtoupper($doc->extension()) }}" data-document-size="{{ $doc->formatted_size }}" data-document-status="{{ $doc->status }}" data-document-created="{{ $doc->created_at?->toIso8601String() }}" data-document-modified="{{ $doc->updated_at?->diffForHumans() }}" data-document-committee="{{ $committeeAbbr[$doc->committee_key] ?? strtoupper($doc->committee_key) }}" data-document-owner="{{ $doc->uploaderName() }}" data-document-version="{{ $doc->currentVersion?->version_number ?? 1 }}" data-document-location="{{ $doc->folder?->name ?? 'Unfiled' }}">
  <div class="document-file document-file-{{ strtolower($doc->extension()) }}" aria-hidden="true" data-file-type="{{ strtoupper($doc->extension()) }}">
    <x-icon :name="match(strtolower($doc->extension())) { 'pdf' => 'file-pdf', 'doc', 'docx' => 'file-word', 'xls', 'xlsx', 'csv' => 'file-sheet', 'png', 'jpg', 'jpeg', 'webp' => 'file-image', 'txt' => 'file-text', default => 'file' }" />
    <span>{{ strtoupper($doc->extension()) }}</span>
  </div>

  <div class="document-summary">
    <h2 class="document-title">{{ $doc->title }}</h2>
    <span class="document-grid-type">{{ strtoupper($doc->extension()) }} · {{ $doc->formatted_size }}</span>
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

  <span class="document-list-type">{{ strtoupper($doc->extension()) }}</span>
  <span class="document-list-size">{{ $doc->formatted_size }}</span>
  <span class="document-list-modified">{{ $doc->created_at->diffForHumans() }}</span>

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

  <div class="document-actions" aria-label="Actions for {{ $doc->title }}">
    <details class="document-item-menu">
      <summary aria-label="Actions for {{ $doc->title }}" title="Actions"><x-icon name="more" /></summary>
      <div class="document-item-menu-popover" role="menu" aria-label="Actions for {{ $doc->title }}">
        <a role="menuitem" href="{{ route($prefix.'.documents.download', $doc) }}"><x-icon name="download" />Download</a>
        <button type="button" role="menuitem" data-explorer-open-details data-open-modal="docModal-{{ $doc->id }}" data-doc-open-tab="details"><x-icon name="info" />Details</button>
        @if($doc->versions->isNotEmpty() || auth()->user()->can('revise', $doc))
          <button type="button" role="menuitem" data-open-modal="docModal-{{ $doc->id }}" data-doc-open-tab="versions"><x-icon name="clock" />Versions</button>
        @endif
        @if($canShare)
          <button type="button" role="menuitem" data-open-modal="docModal-{{ $doc->id }}" data-doc-open-tab="sharing"><x-icon name="share" />Share</button>
        @endif
        @if($canDelete ?? false)
          <form method="POST" action="{{ route($prefix.'.documents.destroy', $doc) }}" data-confirm data-confirm-title="Delete document?" data-confirm-message="This archives the document and keeps its history." data-confirm-action="Delete document" data-confirm-variant="danger">
            @csrf @method('DELETE')
            <button type="submit" role="menuitem"><x-icon name="trash" />Delete</button>
          </form>
        @endif
      </div>
    </details>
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
@endif
