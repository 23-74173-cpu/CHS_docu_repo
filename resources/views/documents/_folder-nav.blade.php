@php
  $folderPath = $currentFolder ? \App\Services\FolderAccess::path($currentFolder) : [];
  $rootId = $folderPath[0]->id ?? null;
  $linkTab = in_array($tab ?? '', ['shared', 'queue'], true) ? null : ($tab ?? null);
  $folderState = array_filter(['view' => $prefix === 'member' ? 'folders' : null, 'q' => request('q'), 'committee' => request('committee'), 'type' => request('type'), 'uploader' => request('uploader'), 'status' => request('status'), 'archived' => request('archived'), 'sort' => request('sort'), 'dir' => request('dir')]);
  $allActive = $currentFolder === null && request('folder') === 'all';
  $allHref = $prefix === 'admin'
      ? route('admin.documents', array_merge($folderState, ['folder' => 'all'], array_filter(['tab' => $linkTab])))
      : route('member.documents', array_filter(['tab' => $linkTab, 'folder' => 'all', 'view' => 'folders', 'q' => request('q'), 'type' => request('type')]));
@endphp
<nav class="folder-nav" aria-label="Folder locations">
  <a
    class="folder-root-link{{ $allActive ? ' is-active' : '' }}"
    href="{{ $allHref }}"
    @if($allActive) aria-current="page" @endif
  >
    <x-icon name="documents" />
    <span>{{ $prefix === 'admin' ? 'All documents' : 'All folders' }}</span>
  </a>

  @foreach($folderRoots as $root)
    <a
      class="folder-root-link{{ $rootId === $root->id && ! ($root->isPersonal() && request('folder') === 'unfiled') ? ' is-active' : '' }}"
      href="{{ route($prefix.'.documents', array_merge($folderState, ['folder' => $root->isPersonal() ? 'personal' : $root->id], array_filter(['tab' => $linkTab]))) }}"
      @if($rootId === $root->id && $currentFolder && (int) $currentFolder->id === (int) $root->id) aria-current="page" @endif
    >
      <x-icon name="documents" />
      <span>{{ $root->name }}</span>
    </a>
  @endforeach

  @if($prefix === 'member' && isset($personalRoot))
    <a class="folder-root-link folder-root-link-personal{{ $rootId === $personalRoot->id && request('folder') !== 'unfiled' ? ' is-active' : '' }}" href="{{ route($prefix.'.documents', array_merge($folderState, ['folder' => 'personal'], array_filter(['tab' => $linkTab]))) }}" @if($rootId === $personalRoot->id && request('folder') !== 'unfiled') aria-current="page" @endif>
      <x-icon name="documents" />
      <span>My folders</span>
    </a>
    <a class="folder-root-link folder-root-link-personal{{ request('folder') === 'unfiled' ? ' is-active' : '' }}" href="{{ route($prefix.'.documents', array_merge($folderState, ['folder' => 'unfiled'], array_filter(['tab' => $linkTab]))) }}" @if(request('folder') === 'unfiled') aria-current="page" @endif>
      <x-icon name="documents" />
      <span>Unfiled</span>
    </a>
  @endif

  @if($folderRoot && $folderTree !== [])
    <div class="folder-tree-label">Inside {{ $folderRoot->name }}</div>
    <ul class="folder-tree">
      @include('documents._folder-tree-items', [
        'nodes' => $folderTree,
        'prefix' => $prefix,
        'tab' => $linkTab,
        'currentFolder' => $currentFolder,
        'folderCounts' => $folderCounts,
      ])
    </ul>
  @endif
</nav>
