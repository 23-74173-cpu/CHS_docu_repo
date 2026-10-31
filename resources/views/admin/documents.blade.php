@extends('layouts.admin')

@section('title', 'Documents')

@section('content')
@php
  $hasFilters = request()->filled('q') || request()->filled('committee') || request()->filled('type')
      || request()->filled('uploader') || request()->filled('status') || !empty($archived);
  $committeeAbbr = collect($committees)->mapWithKeys(fn ($label, $id) => [$id => explode(' — ', $label)[0]])->all();
@endphp
<div class="stack admin-documents admin-redesign ui-stack">
@if(!empty($archived))
  <div class="document-feedback-callout" role="status">
    <x-icon name="archive" />
    <div><p><strong>Archived documents</strong></p><p class="muted">These records are hidden from committees. File bytes, versions, shares, and history are retained; restore only when appropriate.</p></div>
  </div>
@endif
<div class="document-workspace-content">
  @include('documents._folder-browser', [
      'prefix' => 'admin',
      'tab' => null,
      'currentFolder' => $currentFolder,
      'folderRoot' => $folderRoot,
      'folderRoots' => $folderRoots,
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
      'committeeAbbr' => $committeeAbbr,
      'committees' => $committees,
      'typeKinds' => $typeKinds,
      'uploaders' => $uploaders,
      'statuses' => $statuses,
      'sharedGrants' => $sharedGrants,
      'sharedUsers' => $sharedUsers,
      'sharedCommittees' => $sharedCommittees,
  ])
</div>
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
@endsection
