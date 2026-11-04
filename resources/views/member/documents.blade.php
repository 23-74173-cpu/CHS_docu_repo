@extends('layouts.member')

@section('title', 'Documents')

@section('content')
@php
  $folderId = $currentFolder?->id;
  $folderQuery = in_array(request('folder'), ['all', 'unfiled', 'personal'], true) ? request('folder') : $folderId;
  $tabUrl = fn ($key) => route('member.documents', array_filter(['tab' => $key, 'folder' => $folderQuery, 'q' => request('q'), 'type' => request('type'), 'view' => request('view'), 'sort' => request('sort'), 'dir' => request('dir')]));
  $showFolderBrowser = !in_array($tab, ['shared', 'queue'], true);
  $hasFilters = request()->filled('q') || request()->filled('type');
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
@if(!$activeCommittee && !$currentFolder)
  <x-ui.empty-state icon="documents" title="Your account is not assigned to a committee yet." description="Document access unlocks after an administrator assigns you to a committee." />
@else
<div class="stack ui-stack member-documents-page">
<x-ui.connected label="Documents">
  <x-ui.tabs label="Document tabs" data-link-tabs>
    @foreach($visibleTabs as $tabKey)
      <x-ui.tab :href="$tabUrl($tabKey)" :active="$tab === $tabKey" :badge="($tabs[$tabKey] ?? 0) > 0 ? $tabs[$tabKey] : null">{{ $tabLabels[$tabKey] }}</x-ui.tab>
    @endforeach
  </x-ui.tabs>

  <x-ui.tab-panels>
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
      'pinnedFolders' => $pinnedFolders ?? collect(),
      'explorerFolders' => $explorerFolders ?? collect(),
      'pinnedFolderIds' => $pinnedFolderIds ?? collect(),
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
      'activeCommittee' => $activeCommittee,
      'committeeAbbr' => $committeeAbbr,
      'typeKinds' => $typeKinds,
      'otherCommittees' => $otherCommittees,
      'executives' => $executives ?? collect(),
      'archived' => false,
      'sharedGrants' => collect(),
      'sharedUsers' => collect(),
      'sharedCommittees' => [],
    ])
  @else
    <div class="page-search-source" data-page-search-source>
      <form method="GET" action="{{ route('member.documents') }}" class="header-search" role="search" aria-label="Search documents" data-page-search>
        <input type="hidden" name="tab" value="{{ $tab }}" />
        @if(request()->filled('folder'))<input type="hidden" name="folder" value="{{ request('folder') }}" />@endif
        @if(request()->filled('type'))<input type="hidden" name="type" value="{{ request('type') }}" />@endif
        <label class="visually-hidden" for="member-shared-document-search">Search documents</label>
        <span class="search-wrap"><x-icon name="search" /><input id="member-shared-document-search" type="search" name="q" value="{{ request('q') }}" placeholder="Search documents" /></span>
      </form>
    </div>
    <x-ui.lazy-section label="Document list" minHeight="12rem">
      @fragment('document-results')
        @include('documents._results', [
          'prefix' => 'member',
          'committeeAbbr' => $committeeAbbr,
          'activeCommittee' => $activeCommittee,
          'tab' => $tab,
          'resetUrl' => route('member.documents', array_filter(['tab' => $tab, 'view' => request('view')])),
          'currentFolder' => null,
          'folderScoped' => false,
          'documentMoveTargets' => $documentMoveTargets,
          'personalMode' => false,
          'hasFilters' => $hasFilters,
          'chips' => [],
          'otherCommittees' => $otherCommittees ?? [],
          'executives' => $executives ?? collect(),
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
@endsection
