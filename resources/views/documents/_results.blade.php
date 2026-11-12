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
  $pinnedFolderIdValues = collect($pinnedFolderIds ?? [])->map(fn ($id) => (int) $id)->all();
  $folderCounts = $folderCounts ?? [];
  $explorerFolders = $explorerFolders ?? collect();
  $archivedFolders = $archivedFolders ?? collect();
  $gridFolders = $explorerFolders->sortBy('name');
  $gridArchivedFolders = $archivedFolders;
  $gridDocumentCount = $documents->total();
  $canManageFolder = $canManageFolder ?? false;
  $canUploadHere = ! $archived && (($prefix === 'admin' && $currentFolder && auth()->user()->can('acceptDocument', $currentFolder))
      || ($prefix === 'member' && $currentFolder && auth()->user()->can('acceptDocument', $currentFolder))
      || ($prefix === 'member' && ! $folderScoped && !($isUnfiled ?? false) && ($activeCommittee ?? null) !== null && auth()->user()->can('upload', [\App\Models\Document::class, $activeCommittee])));
@endphp
<section class="document-results docs-results" id="documentResults" data-document-results aria-busy="false" tabindex="-1" data-filtered="{{ $hasFilters ? 'true' : 'false' }}">
  <div class="document-results-progress" data-document-progress aria-hidden="true"><span></span></div>

  <div class="docs-content" data-explorer-items>
      <div class="docs-content-header">
        <h2 class="explorer-section-title" id="documents-heading">{{ $archived ? 'Archived items' : 'Files and folders' }}</h2>
        <span class="docs-result-count">{{ $explorerFolders->count() + $archivedFolders->count() }} folders · {{ number_format($documents->total()) }} documents</span>
      </div>

    @if(request()->query('view', 'grid') === 'list')
    @php
      $listFolders = collect($explorerFolders ?? [])->sortBy('name');
      $listArchivedFolders = collect($archivedFolders ?? []);
      $listDocuments = $documents->getCollection();
    @endphp
    <div class="docs-list" data-document-grid data-document-view="list" aria-labelledby="documents-heading">
      <div class="docs-list__header" aria-hidden="true"><span>Name</span><span>Type</span><span>Size</span><span>Modified</span><span></span></div>
        @foreach($listFolders as $child)
          @include('documents._list-row', ['kind' => 'folder', 'item' => $child])
        @endforeach
        @foreach($listArchivedFolders as $child)
          @include('documents._list-row', ['kind' => 'archived-folder', 'item' => $child])
        @endforeach
      @if($listDocuments->count())
        @foreach($listDocuments as $doc)
          @php($myShare = $prefix === 'member' && $tab === 'shared' ? $doc->shares->firstWhere('committee_key', $activeCommittee) : null)
          @include('documents._list-row', ['kind' => 'document', 'item' => $doc, 'canShare' => $prefix === 'admin' || auth()->user()->can('share', $doc)])
        @endforeach
      @endif
    </div>
    @else
    <div class="docs-grid" role="region" data-document-grid data-document-view="grid" aria-labelledby="documents-heading">
        @if($gridFolders->isNotEmpty() || $gridArchivedFolders->isNotEmpty())
          <h3 class="docs-group-heading">Folders <span>{{ $gridFolders->count() + $gridArchivedFolders->count() }} {{ \Illuminate\Support\Str::plural('folder', $gridFolders->count() + $gridArchivedFolders->count()) }}</span></h3>
        @endif
        @foreach($gridFolders as $child)
          <x-documents.folder-card :folder="$child" :prefix="$prefix" :current-folder="$currentFolder" :committee-abbr="$committeeAbbr" :count="$folderCounts[$child->id] ?? 0" :pinned-ids="$pinnedFolderIdValues" />
        @endforeach
        @foreach($gridArchivedFolders as $child)
          <div class="docs-card docs-card--folder is-archived explorer-entry" data-explorer-entry data-entry-kind="archived-folder">
            <x-documents.file-icon folder />
            <span class="docs-card-name" title="{{ $child->name }}">{{ $child->name }}</span>
            <span class="docs-folder-meta">Archived</span>
            @if($canManageFolder ?? false)
              <form method="POST" action="{{ route($prefix.'.folders.restore', $child) }}" data-confirm data-confirm-title="Restore folder?" data-confirm-message="The folder and its contents become visible again." data-confirm-action="Restore folder" data-confirm-variant="default">
                @csrf
                <input type="hidden" name="tab" value="{{ $tab ?? '' }}" />
                <button type="submit" class="btn btn-small btn-outline">Restore</button>
              </form>
            @endif
          </div>
        @endforeach
      @if($gridDocumentCount)
        <h3 class="docs-group-heading">Documents <span>{{ number_format($gridDocumentCount) }} {{ \Illuminate\Support\Str::plural('file', $gridDocumentCount) }}</span></h3>
        @foreach($documents as $doc)
          @php($myShare = $prefix === 'member' && $tab === 'shared' ? $doc->shares->firstWhere('committee_key', $activeCommittee) : null)
          @include('documents._card', [
            'doc' => $doc,
            'prefix' => $prefix,
            'committeeAbbr' => $committeeAbbr,
            'canShare' => $prefix === 'admin' || auth()->user()->can('share', $doc),
            'canDelete' => $prefix === 'admin' || auth()->user()->can('delete', $doc),
            'canEdit' => auth()->user()->can('update', $doc),
            'share' => $myShare,
            'personalMode' => $personalMode,
            'hasPersonalPlacement' => $personalPlacement->has($doc->id),
            'currentFolder' => $currentFolder,
            'personalFolderId' => $currentPersonalFolderId,
            'personalRootId' => $personalRootId,
            'personalRoot' => $personalRoot ?? null,
            'tab' => $tab,
          ])
        @endforeach
      @endif
      </div>
    @endif
      @if($documents->count() && !empty($inExplorerWorkspace) && $documents->hasMorePages())
        <p class="document-pagination-note">Showing the first {{ $documents->count() }} documents. Refine search to narrow this folder.</p>
      @elseif($documents->count())
        <div class="document-pagination">{{ $documents->links() }}</div>
      @endif
      @if(!$documents->count() && !($explorerFolders ?? collect())->count() && !($archivedFolders ?? collect())->count())
      {{-- Set the empty-state variables with consecutive inline statements only;
           a multi-line PHP block here would be swallowed by the earlier inline one. --}}
      @php($emptyAction = $hasFilters ? 'reset' : ($canUploadHere ? 'upload' : null))
      @php($emptyTitle = 'No documents yet.')
      @php($emptyDescription = $canUploadHere ? 'Upload the first one.' : 'No documents here are visible to you.')
      @php($memberOwnedTab = $prefix === 'member' && in_array($tab, ['draft', 'pending_review', 'pending_approval', 'revision_required', 'approved', 'rejected'], true))
      @if($hasFilters)
        @php($emptyAction = null)
        @php($emptyTitle = 'No results found')
        @php($emptyDescription = 'Try another term, or clear the active filters to see everything.')
      @elseif($folderScoped && $currentFolder && $currentFolder->isShared() && ! $canUploadHere)
        @php($emptyTitle = 'No visible documents in this folder.')
        @php($emptyDescription = 'Documents in Council Shared still follow their own approval and share rules.')
      @elseif($prefix === 'member' && $tab === 'shared')
        @php($emptyAction = null)
        @php($emptyTitle = 'No documents shared with your committee yet.')
        @php($emptyDescription = 'Documents another committee shares with you appear here.')
      @elseif($prefix === 'member' && $tab === 'queue')
        @php($emptyAction = null)
        @php($emptyTitle = 'Nothing is waiting for your review or approval.')
        @php($emptyDescription = 'Items assigned to you for review or approval appear here.')
      @elseif($archived)
        @php($emptyTitle = 'No archived documents match your filters.')
        @php($emptyDescription = 'There are no archived documents in this view.')
      @elseif($folderScoped && $currentFolder)
        @php($emptyAction = null)
        @php($emptyTitle = 'This folder is empty.')
        @php($emptyDescription = 'There are no items in this folder.')
      @elseif($prefix === 'member' && $activeCommittee && !$folderScoped)
        @php($emptyTitle = 'This location is empty.')
        @php($emptyDescription = $canUploadHere ? 'Upload the first one.' : 'No documents here are visible to you.')
      @elseif($memberOwnedTab)
        @php($emptyTitle = 'No '.strtolower(str_replace('_', ' ', $tab)).' documents yet.')
        @php($emptyDescription = 'Upload the first one.')
      @endif
       <div class="docs-empty{{ $hasFilters ? ' is-filtered-empty' : ' is-folder-empty' }}" role="status">
        <x-icon name="{{ $hasFilters ? 'search' : ($folderScoped ? 'folder' : 'documents') }}" />
        <div><strong>{{ $emptyTitle }}</strong><p>{{ $emptyDescription }}</p></div>
        @if($emptyAction === 'upload')
          <button type="button" class="btn btn-small btn-outline" data-open-modal="uploadModal"><x-icon name="upload" />Upload document</button>
        @elseif($emptyAction === 'reset')
          <a class="btn btn-small btn-quiet" href="{{ $resetUrl }}" data-document-reset>Reset filters</a>
        @endif
      </div>
      @endif
  </div>

  @if(!empty($inExplorerWorkspace))
    @php($explorerTotal = ($explorerFolders ?? collect())->count() + ($archivedFolders ?? collect())->count() + $documents->count())
     <span class="visually-hidden" role="status" data-explorer-status-count data-total-count="{{ $explorerTotal }}">{{ $explorerTotal }} {{ \Illuminate\Support\Str::plural('item', $explorerTotal) }}</span>
  @endif

  @foreach($documents as $doc)
      @include('documents._detail-modal', [
      'doc' => $doc,
      'prefix' => $prefix,
      'committeeAbbr' => $committeeAbbr,
      'canShare' => $prefix === 'admin' || auth()->user()->can('share', $doc),
      'canEdit' => $prefix === 'admin' || auth()->user()->can('update', $doc),
      'canDelete' => $prefix === 'admin' || auth()->user()->can('delete', $doc),
      'canRevise' => auth()->user()->can('revise', $doc),
      'canRestore' => auth()->user()->can('restore', $doc),
      'showActivity' => $prefix === 'admin' || auth()->user()->belongsToCommittee($doc->committee_key),
        'shareOptions' => $prefix === 'admin'
          ? collect($otherCommittees ?? [])->reject(fn ($label, $id) => $id === $doc->committee_key)->all()
          : ($otherCommittees ?? []),
       'executives' => $executives ?? collect(),
       'personalMode' => $personalMode,
       'personalPlacement' => $personalPlacement,
       'personalRoot' => $personalRoot ?? null,
       'currentPersonalFolderId' => $currentFolder?->isPersonal() ? $currentFolder->id : null,
       'personalRootId' => $personalRoot?->id,
     ])
  @endforeach
  @include('documents._folder-info-modal')
</section>
