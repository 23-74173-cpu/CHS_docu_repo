@php
  $currentFolder = $currentFolder ?? null;
  $folderScoped = $folderScoped ?? false;
  $documentMoveTargets = $documentMoveTargets ?? [];
  $personalMode = $personalMode ?? false;
  $personalPlacement = $personalPlacement ?? collect();
  $personalRoot = $personalRoot ?? null;
  $currentPersonalFolderId = $currentPersonalFolderId ?? null;
  $personalRootId = $personalRootId ?? $personalRoot?->id;
  $committeeAbbr = $committeeAbbr ?? [];
  $hasFilters = $hasFilters ?? false;
  $chips = $chips ?? [];
  $archived = $archived ?? false;
  $canUploadHere = ! $archived && ($prefix === 'admin'
      || ($currentFolder && auth()->user()->can('acceptDocument', $currentFolder))
      || ($prefix === 'member' && ! $folderScoped && ($activeCommittee ?? null) !== null));
@endphp
<section class="document-results" id="documentResults" data-document-results aria-busy="false" tabindex="-1">
  <div class="document-results-progress" data-document-progress aria-hidden="true"><span></span></div>

  <div class="document-list-shell">
    <div class="document-list-head">
      <p class="list-count" role="status">{{ $documents->total() }} {{ \Illuminate\Support\Str::plural('document', $documents->total()) }}</p>
      <nav class="document-sort" aria-label="Sort documents">
        <span>Sort</span>
        <a href="{{ $sortUrl('title') }}" @if($sort === 'title') aria-current="true" @endif>Title{{ $arrow('title') }}</a>
        <a href="{{ $sortUrl('size') }}" @if($sort === 'size') aria-current="true" @endif>Size{{ $arrow('size') }}</a>
        <a href="{{ $sortUrl('created_at') }}" @if($sort === 'created_at') aria-current="true" @endif>Date{{ $arrow('created_at') }}</a>
      </nav>
    </div>

    @if($documents->count())
      <div class="document-list" data-document-grid>
        @foreach($documents as $doc)
          @php($myShare = $prefix === 'member' && $tab === 'shared' ? $doc->shares->firstWhere('committee_key', $activeCommittee) : null)
          @include('documents._card', [
            'doc' => $doc,
            'prefix' => $prefix,
            'committeeAbbr' => $committeeAbbr,
            'canShare' => $prefix === 'admin' || auth()->user()->can('share', $doc),
            'share' => $myShare,
            'personalMode' => $personalMode,
            'hasPersonalPlacement' => $personalPlacement->has($doc->id),
            'personalFolderId' => $currentPersonalFolderId,
            'personalRootId' => $personalRootId,
            'personalRoot' => $personalRoot ?? null,
            'tab' => $tab,
          ])
        @endforeach
      </div>
      <div class="document-pagination">{{ $documents->links() }}</div>
    @else
      {{-- Set the empty-state variables with consecutive inline statements only;
           a multi-line PHP block here would be swallowed by the earlier inline one. --}}
      @php($emptyAction = $hasFilters ? 'reset' : ($canUploadHere ? 'upload' : null))
      @php($emptyTitle = 'No documents yet.')
      @php($emptyDescription = 'Upload the first one.')
      @php($memberOwnedTab = $prefix === 'member' && in_array($tab, ['draft', 'pending_review', 'pending_approval', 'revision_required', 'approved', 'rejected'], true))
      @if($hasFilters)
        @php($emptyTitle = 'No documents match your search or filters.')
        @php($emptyDescription = 'Try another term, or clear the active filters to see everything.')
      @elseif($folderScoped && $currentFolder && $currentFolder->isShared() && ! $canUploadHere)
        @php($emptyTitle = 'No visible documents in this folder.')
        @php($emptyDescription = 'Documents in Council Shared still follow their own approval and share rules.')
      @elseif($archived)
        @php($emptyTitle = 'No archived documents match your filters.')
        @php($emptyDescription = 'Archived records stay recoverable; file bytes, versions, shares, and history are retained.')
      @elseif($folderScoped && $currentFolder)
        @php($emptyTitle = 'This folder is empty.')
        @php($emptyDescription = $canUploadHere ? 'Upload the first one.' : 'No documents here are visible to you.')
      @elseif($prefix === 'member' && $tab === 'shared')
        @php($emptyAction = null)
        @php($emptyTitle = 'No documents shared with your committee yet.')
        @php($emptyDescription = 'Documents another committee shares with you appear here.')
      @elseif($prefix === 'member' && $tab === 'queue')
        @php($emptyAction = null)
        @php($emptyTitle = 'Nothing is waiting for your review or approval.')
        @php($emptyDescription = 'Items assigned to you for review or approval appear here.')
      @elseif($memberOwnedTab)
        @php($emptyTitle = 'No '.strtolower(str_replace('_', ' ', $tab)).' documents yet.')
        @php($emptyDescription = 'Upload the first one.')
      @endif
      <x-ui.empty-state icon="documents" :title="$emptyTitle" :description="$emptyDescription" variant="section">
        @if($emptyAction === 'upload')
          <x-slot:action><button type="button" class="btn btn-outline" data-open-modal="uploadModal"><x-icon name="upload" />Upload document</button></x-slot:action>
        @elseif($emptyAction === 'reset')
          <x-slot:action><a class="btn btn-quiet" href="{{ $resetUrl }}">Reset filters</a></x-slot:action>
        @endif
      </x-ui.empty-state>
    @endif
  </div>

  @foreach($documents as $doc)
      @include('documents._detail-modal', [
      'doc' => $doc,
      'prefix' => $prefix,
      'committeeAbbr' => $committeeAbbr,
      'committeeAbbr' => $committeeAbbr,
      'canShare' => $prefix === 'admin' || auth()->user()->can('share', $doc),
      'canEdit' => $prefix === 'admin' || auth()->user()->can('update', $doc),
      'canDelete' => $prefix === 'admin' || auth()->user()->can('delete', $doc),
      'canRevise' => auth()->user()->can('revise', $doc),
      'canRestore' => auth()->user()->can('restore', $doc),
      'showActivity' => $prefix === 'admin' || auth()->user()->belongsToCommittee($doc->committee_key),
       'shareOptions' => $prefix === 'admin'
         ? collect($otherCommittees)->reject(fn ($label, $id) => $id === $doc->committee_key)->all()
         : $otherCommittees,
       'executives' => $executives ?? collect(),
       'committeeAbbr' => $committeeAbbr,
       'personalMode' => $personalMode,
       'personalPlacement' => $personalPlacement,
       'personalRoot' => $personalRoot ?? null,
       'currentPersonalFolderId' => $currentFolder?->isPersonal() ? $currentFolder->id : null,
       'personalRootId' => $personalRoot?->id,
     ])
  @endforeach
</section>
