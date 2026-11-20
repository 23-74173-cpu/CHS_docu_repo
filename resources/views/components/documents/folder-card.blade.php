@props(['folder', 'prefix', 'currentFolder' => null, 'committeeAbbr' => [], 'count' => 0, 'pinnedIds' => []])
@php
  $moveAllowed = $prefix === 'member' && $currentFolder && !$currentFolder->isPersonal() && auth()->user()->can('manage', $folder) && $folder->scope === $currentFolder->scope && $folder->committee_key === $currentFolder->committee_key && $folder->owner_id === $currentFolder->owner_id && !$folder->isRoot();
  $dropAllowed = $prefix === 'member' && auth()->user()->can('createIn', $folder);
  $scope = $folder->isPersonal() ? 'My folders' : ($folder->isShared() ? 'Council Shared' : ($committeeAbbr[$folder->committee_key] ?? 'Committee'));
  $url = route($prefix.'.documents', array_merge(request()->query(), ['folder' => $folder->id, 'view' => 'grid']));
@endphp
<article class="docs-card docs-card--folder explorer-entry{{ $folder->isShared() ? ' docs-card--shared' : '' }}{{ \App\Services\CommitteeRegistry::isDemo($folder->committee_key) ? ' docs-card--demo' : '' }}" data-explorer-folder data-explorer-entry data-entry-kind="folder" data-folder-url="{{ $url }}" data-folder-id="{{ $folder->id }}" data-folder-name="{{ $folder->name }}" data-folder-type="Folder" data-folder-count="{{ $count }}" data-folder-scope="{{ $scope }}" data-folder-created="{{ $folder->created_at?->toIso8601String() }}" data-folder-updated-at="{{ $folder->updated_at?->toIso8601String() }}" data-folder-location="{{ $currentFolder?->name ?? 'Home' }}" data-pin-url="{{ $prefix === 'member' ? route('member.folders.pin', $folder) : '' }}" data-unpin-url="{{ $prefix === 'member' ? route('member.folders.unpin', $folder) : '' }}" data-folder-move-url="{{ $moveAllowed ? route('member.folders.move', $folder) : '' }}" data-drop-target="{{ $dropAllowed ? $folder->id : '' }}" draggable="{{ $moveAllowed ? 'true' : 'false' }}" data-is-pinned="{{ in_array((int) $folder->id, $pinnedIds, true) ? 'true' : 'false' }}" data-selected="false" tabindex="0" aria-label="{{ $folder->name }}, folder">
  <a class="docs-folder-link" href="{{ $url }}" title="{{ $folder->name }}">
    <x-documents.file-icon folder :shared="$folder->isShared()" />
    <span class="docs-card-name">{{ $folder->name }}</span>
    <div class="docs-folder-kind"><span class="docs-folder-scope">{{ $scope }}</span></div>
  </a>
  <div class="docs-folder-meta"><span>{{ $scope }}</span><span>{{ number_format($count) }} {{ \Illuminate\Support\Str::plural('file', $count) }}</span></div>
  <x-documents.folder-menu :folder="$folder" :prefix="$prefix" />
</article>
