@php
  $prefix = $prefix ?? 'member';
  $canShare = $canShare ?? false;
  $folderCounts = $folderCounts ?? [];
  $committeeAbbr = $committeeAbbr ?? [];
  $kind = $kind ?? 'document';
  $isFolder = in_array($kind, ['folder', 'archived-folder'], true);
  $isArchivedFolder = $kind === 'archived-folder';
  $item = $item ?? null;
  $name = $isFolder ? $item->name : $item->title;
  $type = $isFolder ? 'Folder' : strtoupper($item->extension());
  $modified = $item->updated_at?->diffForHumans() ?? $item->created_at?->diffForHumans() ?? '—';
@endphp
<div
  class="docs-list__row explorer-entry{{ $isArchivedFolder ? ' is-archived' : '' }}"
  data-explorer-entry
  data-entry-kind="{{ $isFolder ? 'folder' : 'document' }}"
  @if($isFolder)
    data-explorer-folder
    data-folder-url="{{ $isArchivedFolder ? '' : route($prefix.'.documents', array_merge(request()->query(), ['folder' => $item->id, 'view' => 'list'])) }}"
    data-folder-id="{{ $item->id }}"
    data-folder-name="{{ $name }}"
    data-folder-type="Folder"
    data-folder-count="{{ $folderCounts[$item->id] ?? 0 }}"
    data-folder-scope="{{ $item->isPersonal() ? 'My folders' : ($item->isShared() ? 'Council Shared' : ($committeeAbbr[$item->committee_key] ?? 'Committee')) }}"
    data-folder-created="{{ $item->created_at?->toIso8601String() }}"
    data-folder-location="{{ $currentFolder?->name ?? 'Home' }}"
  @else
    data-explorer-item
    data-document-id="{{ $item->id }}"
    aria-label="{{ $name }}, {{ $type }}, {{ $item->formatted_size }}"
    data-document-title="{{ $name }}"
    data-document-type="{{ $type }}"
    data-document-size="{{ $item->formatted_size }}"
    data-document-status="{{ $item->status }}"
    data-document-created="{{ $item->created_at?->toIso8601String() }}"
    data-document-modified="{{ $item->updated_at?->diffForHumans() }}"
  @endif
  data-selected="false"
  tabindex="0"
>
  <span class="docs-list__nameCell">
    <span class="docs-list__icon" aria-hidden="true"><x-documents.file-icon :folder="$isFolder" :shared="$isFolder && $item->isShared()" :extension="$isFolder ? '' : $item->extension()" /></span>
    @if($isFolder && !$isArchivedFolder)
      <a class="docs-list__name" title="{{ $name }}" href="{{ route($prefix.'.documents', array_merge(request()->query(), ['folder' => $item->id, 'view' => 'list'])) }}">{{ $name }}</a>
    @else
      <span class="docs-list__name" title="{{ $name }}">{{ $name }}</span>
    @endif
  </span>
  <span class="docs-list__type">{{ $type }}</span>
  <span class="docs-list__size">{{ $isFolder ? '—' : $item->formatted_size }}</span>
  <span class="docs-list__modified">{{ $modified }}</span>
  <span class="docs-list__actions">
    @if($isFolder && !$isArchivedFolder)
      <x-documents.folder-menu :folder="$item" :prefix="$prefix" />
    @elseif(!$isFolder)
      <details class="document-item-menu">
        <summary aria-label="Actions for {{ $name }}" title="Actions"><x-icon name="more-vertical" /></summary>
        <div class="document-item-menu-popover" role="menu" aria-label="Actions for {{ $name }}">
          <a role="menuitem" href="{{ route($prefix.'.documents.download', $item) }}"><x-icon name="download" />Download</a>
          <button type="button" role="menuitem" data-explorer-open-details data-open-modal="docModal-{{ $item->id }}" data-doc-open-tab="details"><x-icon name="info" />Details</button>
          @if($item->versions->isNotEmpty() || auth()->user()->can('revise', $item))
            <button type="button" role="menuitem" data-open-modal="docModal-{{ $item->id }}" data-doc-open-tab="versions"><x-icon name="clock" />Versions</button>
          @endif
          @if($canShare)
            <button type="button" role="menuitem" data-open-modal="docModal-{{ $item->id }}" data-doc-open-tab="sharing"><x-icon name="share" />Share</button>
          @endif
          @if(auth()->user()->can('delete', $item))
            <form method="POST" action="{{ route($prefix.'.documents.destroy', $item) }}" data-confirm data-confirm-review="fields" data-confirm-record="{{ $item->title }}" data-confirm-title="Archive document?" data-confirm-message="Hide this document from committees. File bytes, versions, shares and history will be retained. An authorized administrator can restore it; revoked access will not be recreated." data-confirm-action="Archive document" data-confirm-variant="warning" data-confirm-pending="Archiving…">
              <x-actor-password />
              @csrf @method('DELETE')
              <button type="submit" role="menuitem"><x-icon name="archive" />Archive</button>
            </form>
          @endif
        </div>
      </details>
    @endif
  </span>
</div>
