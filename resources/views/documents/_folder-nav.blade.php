@php
  $folderPath = $currentFolder ? \App\Services\FolderAccess::path($currentFolder) : [];
  $rootId = $folderPath[0]->id ?? null;
  $linkTab = in_array($tab ?? '', ['shared', 'queue'], true) ? null : ($tab ?? null);
  $folderState = array_filter(['q' => request('q'), 'committee' => request('committee'), 'type' => request('type'), 'uploader' => request('uploader'), 'status' => request('status'), 'sort' => request('sort'), 'dir' => request('dir')]);
  $trashActive = $prefix === 'admin' && request()->boolean('archived');
  $sharedRoot = collect($folderRoots)->first(fn ($root) => $root->isShared());
  $networkActive = !$trashActive && ($prefix === 'member' ? ($tab ?? '') === 'shared' : ($sharedRoot && $rootId === $sharedRoot->id));
  $allActive = !$trashActive && !$networkActive && !in_array($tab ?? '', ['shared', 'queue'], true) && ($prefix === 'member'
      ? in_array(request('folder'), [null, 'home', 'all'], true) && (!$currentFolder || ($currentFolder->isCommittee() && $currentFolder->isRoot()))
      : $currentFolder === null);
  $homeHref = route($prefix.'.documents', ['folder' => $prefix === 'member' ? 'home' : 'all', 'view' => request('view', 'grid')]);
  $networkHref = $prefix === 'member'
      ? route('member.documents', ['tab' => 'shared', 'view' => request('view', 'grid')])
      : ($sharedRoot ? route('admin.documents', ['folder' => $sharedRoot->id, 'view' => request('view', 'grid')]) : null);
@endphp
<nav class="folder-nav" aria-label="Folder locations">
  <div class="files-sidebar-title"><x-icon name="documents" /><strong>Files</strong><button type="button" class="explorer-icon-button files-sidebar-search" data-open-document-search aria-label="Search files and folders" title="Search files and folders"><x-icon name="search" /></button></div>
  <div class="files-sidebar-shortcuts" aria-label="Places">
    <a class="folder-root-link{{ $allActive ? ' is-active' : '' }}" data-docs-place="home" href="{{ $homeHref }}" @if($allActive) aria-current="page" @endif><x-icon name="house" /><span>Home</span></a>
    <span class="folder-root-link docs-nav-unavailable" data-docs-place="recent" role="link" aria-disabled="true" title="Recent access and modification history is not available"><x-icon name="history" /><span>Recent <small>Unavailable</small></span></span>
    <span class="folder-root-link docs-nav-unavailable" data-docs-place="starred" role="link" aria-disabled="true" title="Document and folder favorites are not available; folder pinning remains below"><x-icon name="star" /><span>Starred <small>Unavailable</small></span></span>
    @if($networkHref)
      <a class="folder-root-link{{ $networkActive ? ' is-active' : '' }}" data-docs-place="shared" href="{{ $networkHref }}" title="{{ $prefix === 'member' ? 'Documents shared with your committee; granted folders remain below' : 'Council Shared folders and visible documents' }}" @if($networkActive) aria-current="page" @endif><x-icon name="network" /><span>Network / Shared</span></a>
    @else
      <span class="folder-root-link docs-nav-unavailable" data-docs-place="shared" role="link" aria-disabled="true" title="No accessible shared location is available"><x-icon name="network" /><span>Network / Shared <small>Unavailable</small></span></span>
    @endif
    @if($prefix === 'admin')
      <a class="folder-root-link{{ $trashActive ? ' is-active' : '' }}" data-docs-place="trash" href="{{ route('admin.documents', ['folder' => 'all', 'archived' => 1, 'view' => request('view', 'grid')]) }}" title="Archived documents and existing recovery actions" @if($trashActive) aria-current="page" @endif><x-icon name="trash-2" /><span>Trash</span></a>
    @else
      <span class="folder-root-link docs-nav-unavailable" data-docs-place="trash" role="link" aria-disabled="true" title="Archived document recovery is available to administrators only"><x-icon name="trash-2" /><span>Trash <small>Unavailable</small></span></span>
    @endif
  </div>
  @if(collect($folderRoots)->contains(fn ($root) => ! $root->isPersonal()))
    <span class="docs-nav-caption">Committee folders</span>
  @endif

  @foreach($folderRoots as $root)
    @continue($root->isPersonal())
    @php($rootActive = !$trashActive && !$networkActive && !$allActive && $rootId === $root->id)
    <a
      class="folder-root-link{{ $rootActive ? ' is-active' : '' }}"
      href="{{ route($prefix.'.documents', array_merge($folderState, ['folder' => $root->id], array_filter(['tab' => $linkTab, 'view' => request('view', 'grid')]))) }}"
      @if($rootActive && $currentFolder && (int) $currentFolder->id === (int) $root->id) aria-current="page" @endif
    >
      <x-icon name="folder" />
      <span title="{{ $root->name }}">{{ $root->name }}</span>
    </a>
  @endforeach

  @if($prefix === 'member' && isset($personalRoot))
    <span class="docs-nav-caption">Personal</span>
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
