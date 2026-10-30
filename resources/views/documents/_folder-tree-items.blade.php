@foreach($nodes as $node)
  @php($folder = $node['folder'])
  <li>
    <a
      class="folder-tree-link{{ $currentFolder && (int) $currentFolder->id === (int) $folder->id ? ' is-active' : '' }}"
      href="{{ route($prefix.'.documents', array_merge(array_filter(['view' => $prefix === 'member' ? 'folders' : null, 'q' => request('q'), 'committee' => request('committee'), 'type' => request('type'), 'uploader' => request('uploader'), 'status' => request('status'), 'archived' => request('archived'), 'sort' => request('sort'), 'dir' => request('dir')]), ['folder' => $folder->isPersonal() && $folder->isRoot() ? 'personal' : $folder->id], array_filter(['tab' => $tab ?? null]))) }}"
      @if($currentFolder && (int) $currentFolder->id === (int) $folder->id) aria-current="page" @endif
    >
      <x-icon name="documents" />
      <span class="folder-tree-name">{{ $folder->name }}</span>
      <span class="folder-tree-count">{{ $folderCounts[$folder->id] ?? 0 }}</span>
    </a>
    @if($node['children'] !== [])
      <ul class="folder-tree folder-tree-nested">
        @include('documents._folder-tree-items', [
          'nodes' => $node['children'],
          'prefix' => $prefix,
          'tab' => $tab ?? null,
          'currentFolder' => $currentFolder,
          'folderCounts' => $folderCounts,
        ])
      </ul>
    @endif
  </li>
@endforeach
