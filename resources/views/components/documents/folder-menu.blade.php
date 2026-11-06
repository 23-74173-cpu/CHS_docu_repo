@props(['folder', 'prefix'])
<details class="document-item-menu">
  <summary aria-label="Actions for {{ $folder->name }}" title="Folder actions"><x-icon name="more-vertical" /></summary>
  <div class="document-item-menu-popover" role="menu" aria-label="Actions for {{ $folder->name }}">
    <a role="menuitem" href="{{ route($prefix.'.folders.download', $folder) }}"><x-icon name="download" />Download</a>
    <button type="button" role="menuitem" data-folder-info="true" data-info-url="{{ route($prefix.'.folders.info', $folder) }}"><x-icon name="info" />Folder information</button>
    @can('grant', $folder)
      <a role="menuitem" href="{{ route($prefix.'.documents', ['folder' => $folder->id, 'view' => request('view', 'grid')]) }}"><x-icon name="share" />Share</a>
    @endcan
    @can('manage', $folder)
      @if(!$folder->isRoot())
      <form method="POST" action="{{ route($prefix.'.folders.destroy', $folder) }}" data-confirm data-confirm-review="fields" data-confirm-record="{{ $folder->name }}" data-confirm-risk="high" data-confirm-title="Delete folder permanently?" data-confirm-message="{{ $folder->isPersonal() ? 'Delete this folder and remove its personal document placements. The document files and other people’s access remain unchanged. This organization cannot be restored.' : 'Delete this folder permanently. It must have no child folders or documents, including archived documents. This cannot be undone.' }}" data-confirm-action="Delete folder" data-confirm-variant="danger">
        @csrf @method('DELETE')
        <x-actor-password />
        <button type="submit" role="menuitem"><x-icon name="trash" />Delete</button>
      </form>
      @endif
    @endcan
  </div>
</details>
