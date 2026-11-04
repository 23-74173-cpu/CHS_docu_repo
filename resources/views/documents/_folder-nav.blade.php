@php
  $folderPath = $currentFolder ? \App\Services\FolderAccess::path($currentFolder) : [];
  $rootId = $folderPath[0]->id ?? null;
  $linkTab = in_array($tab ?? '', ['shared', 'queue'], true) ? null : ($tab ?? null);
  $folderState = array_filter(['q' => request('q'), 'committee' => request('committee'), 'type' => request('type'), 'uploader' => request('uploader'), 'status' => request('status'), 'archived' => request('archived'), 'sort' => request('sort'), 'dir' => request('dir')]);
  $allActive = $prefix === 'member'
      ? (request('folder') === 'home' || (request('folder') === null && $currentFolder?->isRoot()) || (request('folder') === null && $currentFolder === null))
      : $currentFolder === null && request('folder') === 'all';
  $allHref = $prefix === 'admin'
      ? route('admin.documents', array_merge($folderState, ['folder' => 'all', 'view' => request('view', 'grid')], array_filter(['tab' => $linkTab])))
      : route('member.documents', array_filter(['tab' => $linkTab, 'folder' => 'all', 'q' => request('q'), 'type' => request('type')]));
@endphp
<nav class="folder-nav" aria-label="Folder locations">
  <div class="files-sidebar-title"><x-icon name="documents" /><strong>Files</strong></div>
  <div class="files-sidebar-shortcuts" aria-label="Places">
    <a class="folder-root-link{{ $allActive ? ' is-active' : '' }}" href="{{ $prefix === 'member' ? route('member.documents', array_merge($folderState, ['folder' => 'home', 'view' => request('view', 'grid')], array_filter(['tab' => $linkTab]))) : $allHref }}" @if($allActive) aria-current="page" @endif><x-icon name="home" /><span>Home</span></a>
  </div>
  @if(collect($folderRoots)->contains(fn ($root) => ! $root->isPersonal()))
    <div class="files-sidebar-caption">Committee folders</div>
  @endif

  @foreach($folderRoots as $root)
    @continue($root->isPersonal())
    <a
      class="folder-root-link{{ $rootId === $root->id && !($prefix === 'member' && $root->isCommittee() && $root->isRoot()) ? ' is-active' : '' }}"
      href="{{ route($prefix.'.documents', array_merge($folderState, ['folder' => $root->id], array_filter(['tab' => $linkTab, 'view' => request('view', 'grid')]))) }}"
      @if($rootId === $root->id && $currentFolder && (int) $currentFolder->id === (int) $root->id && !($prefix === 'member' && $root->isCommittee())) aria-current="page" @endif
    >
      <x-icon name="folder" />
      <span title="{{ $root->name }}">{{ $root->name }}</span>
    </a>
  @endforeach

  @if($prefix === 'member' && isset($personalRoot))
    <div class="files-sidebar-caption">Personal</div>
    <a class="folder-root-link folder-root-link-personal{{ $rootId === $personalRoot->id && request('folder') !== 'unfiled' ? ' is-active' : '' }}" href="{{ route($prefix.'.documents', array_merge($folderState, ['folder' => 'personal'], array_filter(['tab' => $linkTab, 'view' => request('view', 'grid')]))) }}" @if($rootId === $personalRoot->id && request('folder') !== 'unfiled') aria-current="page" @endif>
      <x-icon name="folder" />
      <span>My folders</span>
    </a>
    <a class="folder-root-link folder-root-link-personal{{ request('folder') === 'unfiled' ? ' is-active' : '' }}" href="{{ route($prefix.'.documents', array_merge($folderState, ['folder' => 'unfiled'], array_filter(['tab' => $linkTab, 'view' => request('view', 'grid')]))) }}" @if(request('folder') === 'unfiled') aria-current="page" @endif>
      <x-icon name="file" />
      <span>Unfiled</span>
    </a>
  @endif

  @if($prefix === 'member')
    <div class="pinned-folders" data-pinned-folders>
      <h2 class="folder-tree-label">Pinned</h2>
      <ul class="folder-tree pinned-folder-list">
        @forelse(($pinnedFolders ?? collect()) as $pinned)
          <li class="pinned-folder-row">
            <a class="folder-tree-link" href="{{ route('member.documents', array_merge($folderState, ['folder' => $pinned->id], array_filter(['tab' => $linkTab, 'view' => request('view', 'grid')]))) }}" title="{{ $pinned->name }}"><x-icon name="folder" /><span class="folder-tree-name">{{ $pinned->name }}</span></a>
            <form method="POST" action="{{ route('member.folders.unpin', $pinned) }}" class="pinned-unpin-form" data-unpin-form>
              @csrf @method('DELETE')
              <input type="hidden" name="return_folder" value="{{ $currentFolder?->id }}" />
              <input type="hidden" name="tab" value="{{ $tab ?? '' }}" />
              <input type="hidden" name="view" value="{{ request('view', 'grid') }}" />
              <button type="submit" aria-label="Unpin {{ $pinned->name }}" title="Unpin folder"><x-icon name="x" /></button>
            </form>
          </li>
        @empty
          <li class="pinned-folder-empty">Drag a folder here to pin it.</li>
        @endforelse
      </ul>
    </div>
  @endif
</nav>
