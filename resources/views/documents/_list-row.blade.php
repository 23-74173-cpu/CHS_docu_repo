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
  $modified = $isFolder ? ($item->updated_at?->diffForHumans() ?? '—') : $item->created_at->diffForHumans();
  $icon = $isFolder ? 'folder' : match(strtolower($item->extension())) {
    'pdf' => 'file-pdf',
    'doc', 'docx' => 'file-word',
    'xls', 'xlsx', 'csv' => 'file-sheet',
    'png', 'jpg', 'jpeg', 'webp' => 'file-image',
    'txt' => 'file-text',
    default => 'file',
  };
@endphp
<div
  class="docList__row explorer-entry{{ $isArchivedFolder ? ' is-archived' : '' }}"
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
  <span class="docList__nameCell">
    <span class="docList__icon" aria-hidden="true"><x-icon :name="$icon" /></span>
    <span class="docList__name">{{ $name }}</span>
  </span>
  <span class="docList__type">{{ $type }}</span>
  <span class="docList__size">{{ $isFolder ? '—' : $item->formatted_size }}</span>
  <span class="docList__modified">{{ $modified }}</span>
  <span class="docList__actions">
    @if($isFolder && !$isArchivedFolder)
      <details class="document-item-menu">
        <summary aria-label="Actions for {{ $name }}" title="Actions"><x-icon name="more" /></summary>
        <div class="document-item-menu-popover" role="menu">
          <a role="menuitem" href="{{ route($prefix.'.folders.download', $item) }}"><x-icon name="download" />Download</a>
          <button type="button" role="menuitem" data-folder-info="true" data-info-url="{{ route($prefix.'.folders.info', $item) }}" aria-label="Folder info and actions"><x-icon name="info" />Details</button>
          @if(auth()->user()->can('grant', $item))
            <a role="menuitem" href="{{ route($prefix.'.documents', ['folder' => $item->id, 'view' => 'list']) }}"><x-icon name="share" />Share</a>
          @endif
          @if(auth()->user()->can('delete', $item))
            <form method="POST" action="{{ route($prefix.'.folders.destroy', $item) }}" data-confirm data-confirm-title="Delete folder?" data-confirm-message="Only an empty folder can be deleted. This cannot be undone." data-confirm-action="Delete folder" data-confirm-variant="danger">
              @csrf @method('DELETE')
              <button type="submit" role="menuitem"><x-icon name="trash" />Delete</button>
            </form>
          @endif
        </div>
      </details>
    @elseif(!$isFolder)
      <details class="document-item-menu">
        <summary aria-label="Actions for {{ $name }}" title="Actions"><x-icon name="more" /></summary>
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
            <form method="POST" action="{{ route($prefix.'.documents.destroy', $item) }}" data-confirm data-confirm-title="Delete document?" data-confirm-message="This archives the document and keeps its history." data-confirm-action="Delete document" data-confirm-variant="danger">
              @csrf @method('DELETE')
              <button type="submit" role="menuitem"><x-icon name="trash" />Delete</button>
            </form>
          @endif
        </div>
      </details>
    @endif
  </span>
</div>
