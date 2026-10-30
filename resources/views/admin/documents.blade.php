@extends('layouts.admin')

@section('title', 'Documents')

@section('content')
@php
  $sort = request('sort', 'created_at');
  $dir = request('dir', 'desc') === 'asc' ? 'asc' : 'desc';
  $sortUrl = fn ($c) => request()->fullUrlWithQuery(['sort' => $c, 'dir' => ($sort === $c && $dir === 'desc') ? 'asc' : 'desc']);
  $arrow = fn ($c) => $sort === $c ? ($dir === 'asc' ? ' ↑' : ' ↓') : '';
  $baseQuery = fn ($except) => route('admin.documents', collect(request()->query())->except($except)->all());
  $folderId = $currentFolder?->id;
  $folderQuery = request('folder', $folderId ?? 'all');
  $chips = [];
  if (request()->filled('q')) $chips[] = ['label' => 'Search: '.request('q'), 'url' => $baseQuery('q')];
  if ($currentFolder) $chips[] = ['label' => 'Folder: '.$currentFolder->name, 'url' => $baseQuery('folder')];
  if (request()->filled('committee')) $chips[] = ['label' => explode(' — ', $committees[request('committee')] ?? request('committee'))[0], 'url' => $baseQuery('committee')];
  if (request()->filled('type')) $chips[] = ['label' => $typeKinds[request('type')] ?? request('type'), 'url' => $baseQuery('type')];
  if (request()->filled('uploader')) $chips[] = ['label' => ($uploaders->firstWhere('id', (int) request('uploader'))->name ?? 'Uploader'), 'url' => $baseQuery('uploader')];
  if (request()->filled('status')) $chips[] = ['label' => ucfirst(str_replace('_', ' ', request('status'))), 'url' => $baseQuery('status')];
  if (!empty($archived)) $chips[] = ['label' => 'Archived only', 'url' => $baseQuery('archived')];
  $hasFilters = $chips !== [];
  $committeeAbbr = collect($committees)->mapWithKeys(fn ($label, $id) => [$id => explode(' — ', $label)[0]])->all();
@endphp
<div class="stack admin-documents admin-redesign ui-stack">
<x-page-header title="Documents" subtitle="Every committee document. Upload on behalf of any committee, manage shares, and audit activity.">
  <x-slot:actions>
    <a class="btn btn-outline" href="{{ route('admin.documents.export', collect(request()->query())->except('page')->all()) }}"><x-icon name="download" />Export CSV</a>
    <a class="btn btn-quiet" href="{{ route('admin.documents', collect(request()->query())->except(['archived', 'page'])->all() + (!empty($archived) ? [] : ['archived' => 1])) }}"><x-icon name="archive" />{{ !empty($archived) ? 'Active documents' : 'Archived documents' }}</a>
  </x-slot:actions>
</x-page-header>
@if(!empty($archived))
  <div class="document-feedback-callout" role="status">
    <x-icon name="archive" />
    <div><p><strong>Archived documents</strong></p><p class="muted">These records are hidden from committees. File bytes, versions, shares, and history are retained; restore only when appropriate.</p></div>
  </div>
@endif
<div class="page-search-source" data-page-search-source hidden>
    <form method="GET" action="{{ route('admin.documents') }}" class="header-search" role="search" aria-label="Search documents" data-page-search data-header-search data-sync-target="[data-document-filter]">
      <label class="visually-hidden" for="admin-document-search">Search documents</label>
      <input type="hidden" name="folder" value="{{ $folderQuery }}" />
      <span class="search-wrap"><x-icon name="search" /><input id="admin-document-search" type="search" name="q" value="{{ request('q') }}" placeholder="Search documents" /></span>
    </form>
</div>

<x-ui.filter-card label="Filters" label-id="adminDocFiltersLabel">
  <form method="GET" action="{{ route('admin.documents') }}" class="filter-grid" aria-labelledby="adminDocFiltersLabel" aria-controls="documentResults" data-document-filter>
    <input type="hidden" name="q" value="{{ request('q') }}" />
    @if(request()->filled('sort'))<input type="hidden" name="sort" value="{{ request('sort') }}" />@endif
    @if(request()->filled('dir'))<input type="hidden" name="dir" value="{{ request('dir') }}" />@endif
    <input type="hidden" name="folder" value="{{ $folderQuery }}" />
    @if(!empty($archived))<input type="hidden" name="archived" value="1" />@endif
    <div class="field">
      <label for="committee">Committee</label>
      <select id="committee" name="committee">
        <option value="">All committees</option>
        @foreach($committees as $id => $label)
          <option value="{{ $id }}" {{ request('committee') === $id ? 'selected' : '' }}>{{ $label }}</option>
        @endforeach
      </select>
    </div>
    <div class="field">
      <label for="type">Type</label>
      <select id="type" name="type">
        <option value="">All types</option>
        @foreach($typeKinds as $kind => $label)
          <option value="{{ $kind }}" {{ request('type') === $kind ? 'selected' : '' }}>{{ $label }}</option>
        @endforeach
      </select>
    </div>
    <div class="field">
      <label for="uploader">Uploader</label>
      <select id="uploader" name="uploader">
        <option value="">Anyone</option>
        @foreach($uploaders as $u)
          <option value="{{ $u->id }}" {{ (string) request('uploader') === (string) $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
        @endforeach
      </select>
    </div>
    <div class="field">
      <label for="status">Status</label>
      <select id="status" name="status">
        <option value="">All statuses</option>
        @foreach($statuses as $s)
          <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $s)) }}</option>
        @endforeach
      </select>
    </div>
    <div class="filter-actions">
      <a class="btn btn-quiet" href="{{ route('admin.documents', array_filter(['folder' => $folderQuery, 'sort' => request('sort'), 'dir' => request('dir')])) }}" data-document-reset>Reset</a>
      <button class="btn btn-primary" type="submit"><x-icon name="search" />Filter</button>
    </div>
  </form>
</x-ui.filter-card>

<x-ui.lazy-section label="Document workspace" minHeight="18rem">
  @include('documents._folder-browser', [
      'prefix' => 'admin',
      'tab' => null,
      'currentFolder' => $currentFolder,
      'folderRoot' => $folderRoot,
      'folderRoots' => $folderRoots,
      'folderTree' => $folderTree,
      'folderCounts' => $folderCounts,
      'childFolders' => $childFolders,
      'archivedFolders' => $archivedFolders,
      'showArchived' => $showArchived,
      'folderMoveTargets' => $folderMoveTargets,
      'documentMoveTargets' => $documentMoveTargets,
      'folderScoped' => $folderScoped,
      'hasFilters' => $hasFilters,
      'committeeAbbr' => $committeeAbbr,
      'sharedGrants' => $sharedGrants,
      'sharedUsers' => $sharedUsers,
      'sharedCommittees' => $sharedCommittees,
  ])
</x-ui.lazy-section>
</div>

@include('documents._upload-modal', [
  'uploadAction' => route('admin.documents.store'),
  'showCommitteeSelect' => true,
  'showFolderSelect' => true,
  'currentFolder' => $currentFolder,
  'folderOptions' => $uploadFolders,
  'committees' => $committees,
  'accept' => '.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.csv,.txt,.png,.jpg,.jpeg,.webp,.zip',
  'acceptHint' => 'PDF, Office, images, text, or ZIP',
  'maxKb' => config('documents.max_kb'),
  'maxMb' => (int) round(config('documents.max_kb') / 1024),
])

@push('quick-actions')
  @if(!$currentFolder || auth()->user()->can('acceptDocument', $currentFolder))
    @can('upload', [\App\Models\Document::class, null])
      <button type="button" class="qa-item" data-qa-click="[data-open-modal='uploadModal']"><x-icon name="upload" /><span>Upload document</span></button>
    @endcan
  @endif
  <button type="button" class="qa-item" data-qa-click="[data-filter-toggle]"><x-icon name="filter" /><span>Filters</span></button>
  <a class="qa-item" href="{{ route('admin.documents.export', collect(request()->query())->except('page')->all()) }}"><x-icon name="download" /><span>Export CSV</span></a>
   <a class="qa-item" href="{{ route('admin.documents', ['folder' => 'all']) }}"><x-icon name="x" /><span>Reset filters</span></a>
@endpush
@endsection
