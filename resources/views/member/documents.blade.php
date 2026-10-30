@extends('layouts.member')

@section('title', 'Documents')

@section('content')
@php
  $sort = request('sort', 'created_at');
  $dir = request('dir', 'desc') === 'asc' ? 'asc' : 'desc';
  $sortUrl = fn ($c) => request()->fullUrlWithQuery(['sort' => $c, 'dir' => ($sort === $c && $dir === 'desc') ? 'asc' : 'desc']);
  $arrow = fn ($c) => $sort === $c ? ($dir === 'asc' ? ' ↑' : ' ↓') : '';
  $baseQuery = fn ($except) => route('member.documents', collect(request()->query())->except($except)->all());
  $folderId = $currentFolder?->id;
  $folderQuery = in_array(request('folder'), ['all', 'unfiled', 'personal'], true) ? request('folder') : $folderId;
  $tabUrl = fn ($key) => route('member.documents', array_filter(['tab' => $key, 'folder' => $folderQuery, 'q' => request('q'), 'type' => request('type')]));
  $viewMode = request('view', 'cards') === 'folders' ? 'folders' : 'cards';
  $showFolderBrowser = $viewMode === 'folders' || request('folder') !== null;
  $viewUrl = fn ($key) => route('member.documents', array_filter(['tab' => $tab, 'folder' => $folderQuery, 'q' => request('q'), 'type' => request('type'), 'view' => $key]));
  $chips = [];
  if (request()->filled('q')) $chips[] = ['label' => 'Search: '.request('q'), 'url' => $baseQuery('q')];
  if (request()->filled('type')) $chips[] = ['label' => $typeKinds[request('type')] ?? request('type'), 'url' => $baseQuery('type')];
  $hasFilters = $chips !== [];
  $tabLabels = [
    'draft' => 'Drafts',
    'pending_review' => 'Pending Review',
    'pending_approval' => 'Pending Approval',
    'revision_required' => 'Revision Required',
    'approved' => 'Approved',
    'rejected' => 'Rejected',
    'shared' => 'Shared With Us',
    'queue' => 'My Queue',
  ];
  $visibleTabs = ['draft', 'pending_review', 'pending_approval', 'revision_required', 'approved', 'rejected', 'shared'];
  if ($showQueue) $visibleTabs[] = 'queue';
@endphp
<x-page-header title="Documents" subtitle="Drafts move through Project Head review and Facilitating Officer approval before they can be shared." />
<div class="page-search-source" data-page-search-source hidden>
    @if($activeCommittee)
    <form method="GET" action="{{ route('member.documents') }}" class="header-search" role="search" aria-label="Search documents" data-page-search data-header-search data-sync-target="[data-document-filter]">
      <input type="hidden" name="tab" value="{{ $tab }}" />
      @if($folderQuery)<input type="hidden" name="folder" value="{{ $folderQuery }}" />@endif
      <input type="hidden" name="view" value="{{ $viewMode }}" />
      @if(request()->filled('type'))<input type="hidden" name="type" value="{{ request('type') }}" />@endif
      <label class="visually-hidden" for="member-document-search">Search documents</label>
      <span class="search-wrap"><x-icon name="search" /><input id="member-document-search" type="search" name="q" value="{{ request('q') }}" placeholder="Search documents" /></span>
    </form>
    @endif
</div>

@if(!$activeCommittee && !$currentFolder)
  <x-ui.empty-state icon="documents" title="Your account is not assigned to a committee yet." description="Document access unlocks after an administrator assigns you to a committee." />
@else
<div class="stack ui-stack">
<x-ui.connected label="Documents">
  <x-ui.tabs label="Document tabs" data-link-tabs>
    @foreach($visibleTabs as $tabKey)
      <x-ui.tab :href="$tabUrl($tabKey)" :active="$tab === $tabKey" :badge="($tabs[$tabKey] ?? 0) > 0 ? $tabs[$tabKey] : null">{{ $tabLabels[$tabKey] }}</x-ui.tab>
    @endforeach
  </x-ui.tabs>

  <x-ui.tab-panels>
  <x-ui.filter-card label="Filters" label-id="memberDocFiltersLabel">
    <form method="GET" action="{{ route('member.documents') }}" class="filter-grid filter-grid-3" aria-labelledby="memberDocFiltersLabel" aria-controls="documentResults" data-document-filter>
      <input type="hidden" name="tab" value="{{ $tab }}" />
      @if($folderQuery)<input type="hidden" name="folder" value="{{ $folderQuery }}" />@endif
      <input type="hidden" name="q" value="{{ request('q') }}" />
      <div class="field">
        <label for="type">Type</label>
        <select id="type" name="type">
          <option value="">All types</option>
          @foreach($typeKinds as $kind => $label)
            <option value="{{ $kind }}" {{ request('type') === $kind ? 'selected' : '' }}>{{ $label }}</option>
          @endforeach
        </select>
      </div>
      <div class="filter-actions">
        <a class="btn btn-quiet" href="{{ route('member.documents', array_filter(['tab' => $tab, 'folder' => $folderQuery, 'view' => $viewMode])) }}" data-document-reset>Reset</a>
        <button class="btn btn-primary" type="submit"><x-icon name="search" />Filter</button>
      </div>
    </form>
  </x-ui.filter-card>

  @if(!in_array($tab, ['shared', 'queue'], true))
    <x-ui.tabs label="Document view" data-link-tabs>
      <x-ui.tab :href="$viewUrl('cards')" :active="$viewMode === 'cards'">Card view</x-ui.tab>
      <x-ui.tab :href="$viewUrl('folders')" :active="$viewMode === 'folders'">Folders</x-ui.tab>
    </x-ui.tabs>
  @endif

  @if($showFolderBrowser && !in_array($tab, ['shared', 'queue'], true))
    @include('documents._folder-browser', [
      'prefix' => 'member',
      'tab' => $tab,
      'currentFolder' => $currentFolder,
      'folderRoot' => $folderRoot,
      'folderRoots' => $folderRoots,
      'personalRoot' => $personalRoot,
      'folderTree' => $folderTree,
      'folderCounts' => $folderCounts,
      'childFolders' => $childFolders,
      'archivedFolders' => $archivedFolders,
      'showArchived' => $showArchived,
      'folderMoveTargets' => $folderMoveTargets,
      'documentMoveTargets' => $documentMoveTargets,
      'folderScoped' => $folderScoped,
      'hasFilters' => $hasFilters,
      'personalMode' => $personalMode,
      'personalPlacement' => $personalPlacement,
      'isUnfiled' => $isUnfiled,
      'committeeAbbr' => $committeeAbbr,
      'sharedGrants' => collect(),
      'sharedUsers' => collect(),
      'sharedCommittees' => [],
    ])
  @endif

  @if(!$showFolderBrowser || in_array($tab, ['shared', 'queue'], true))
    <x-ui.lazy-section label="Document list" minHeight="12rem">
      @fragment('document-results')
        @include('documents._results', [
          'prefix' => 'member',
          'resetUrl' => route('member.documents', array_filter(['tab' => $tab, 'folder' => $folderQuery, 'view' => $viewMode])),
          'currentFolder' => $currentFolder,
          'folderScoped' => $folderScoped,
          'documentMoveTargets' => $documentMoveTargets,
        ])
      @endfragment
    </x-ui.lazy-section>
  @endif
  </x-ui.tab-panels>
</x-ui.connected>
</div>

  @include('documents._upload-modal', [
    'uploadAction' => route('member.documents.store'),
    'showCommitteeSelect' => false,
    'showFolderSelect' => false,
    'currentFolder' => $currentFolder,
    'folderOptions' => [],
    'committees' => [],
    'accept' => '.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.csv,.txt,.png,.jpg,.jpeg,.webp,.zip',
    'acceptHint' => 'PDF, Office, images, text, or ZIP',
    'maxKb' => config('documents.max_kb'),
    'maxMb' => (int) round(config('documents.max_kb') / 1024),
    'copyFrom' => $copyFrom ?? null,
  ])

@endif
@push('quick-actions')
  @if(!$currentFolder || auth()->user()->can('acceptDocument', $currentFolder))
    @can('upload', [\App\Models\Document::class, null])
      <button type="button" class="qa-item" data-qa-click="[data-open-modal='uploadModal']"><x-icon name="upload" /><span>Upload document</span></button>
    @endcan
  @endif
  @can('createRequest', \App\Models\DocumentRequest::class)
    <a class="qa-item" href="{{ route('member.requests') }}"><x-icon name="inbox" /><span>Request access</span></a>
  @endcan
  @if(auth()->user()->can('upload', [\App\Models\Document::class, null]) || auth()->user()->can('createRequest', \App\Models\DocumentRequest::class))
      <button type="button" class="qa-item" data-qa-click="[data-filter-toggle]"><x-icon name="filter" /><span>Filters</span></button>
  @endif
@endpush
@endsection
