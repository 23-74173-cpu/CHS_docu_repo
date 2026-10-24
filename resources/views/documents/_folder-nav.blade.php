@php
  $folderPath = $currentFolder ? \App\Services\FolderAccess::path($currentFolder) : [];
  $rootId = $folderPath[0]->id ?? null;
  $linkTab = in_array($tab ?? '', ['shared', 'queue'], true) ? null : ($tab ?? null);
  $allActive = $currentFolder === null && ($prefix === 'admin' || request('folder') === 'all');
  $allHref = $prefix === 'admin'
      ? route('admin.documents', array_filter(['tab' => $linkTab]))
      : route('member.documents', array_filter(['tab' => $linkTab, 'folder' => 'all']));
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
      class="folder-root-link{{ $rootId === $root->id ? ' is-active' : '' }}"
      href="{{ route($prefix.'.documents', array_filter(['folder' => $root->id, 'tab' => $linkTab])) }}"
      @if($rootId === $root->id && $currentFolder && (int) $currentFolder->id === (int) $root->id) aria-current="page" @endif
    >
      <x-icon name="documents" />
      <span>{{ $root->name }}</span>
    </a>
  @endforeach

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
