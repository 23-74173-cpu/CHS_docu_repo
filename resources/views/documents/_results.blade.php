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
  $canManageFolder = $canManageFolder ?? false;
  $showSectionHeadings = ! empty($inExplorerWorkspace);
  $canUploadHere = ! $archived && (($prefix === 'admin' && $currentFolder && auth()->user()->can('acceptDocument', $currentFolder))
      || ($prefix === 'member' && $currentFolder && auth()->user()->can('acceptDocument', $currentFolder))
      || ($prefix === 'member' && ! $folderScoped && !($isUnfiled ?? false) && ($activeCommittee ?? null) !== null && auth()->user()->can('upload', [\App\Models\Document::class, $activeCommittee])));
@endphp
<section class="document-results{{ !empty($inExplorerWorkspace) ? ' explorer-entries' : '' }}" id="documentResults" data-document-results aria-busy="false" tabindex="-1" data-filtered="{{ $hasFilters ? 'true' : 'false' }}">
  <div class="document-results-progress" data-document-progress aria-hidden="true"><span></span></div>

  <div class="document-list-shell" data-explorer-items>
      <div class="document-list-head">
        <h3 class="explorer-section-title" id="documents-heading"><span class="visually-hidden">Documents</span></h3>
      </div>

    @if(request()->query('view', 'grid') === 'list')
    @php
      $listFolders = collect($explorerFolders ?? [])->sortBy('name');
      $listArchivedFolders = collect($archivedFolders ?? []);
      $listDocuments = $documents->getCollection();
      $listFolderCount = $listFolders->count() + $listArchivedFolders->count();
    @endphp
    <div class="document-list docList" data-document-grid data-document-view="list" aria-labelledby="documents-heading">
      <div class="docList__header" aria-hidden="true"><span>Name</span><span>Type</span><span>Size</span><span>Modified</span><span></span></div>
      @if($listFolderCount)
        @if($showSectionHeadings)
          <div class="document-list-section"><h2>Folders</h2><span>{{ $listFolderCount }} {{ \Illuminate\Support\Str::plural('folder', $listFolderCount) }}</span></div>
        @endif
        @foreach($listFolders as $child)
          @include('documents._list-row', ['kind' => 'folder', 'item' => $child])
        @endforeach
        @foreach($listArchivedFolders as $child)
          @include('documents._list-row', ['kind' => 'archived-folder', 'item' => $child])
        @endforeach
      @endif
      @if($listDocuments->count())
        @if($showSectionHeadings)
          <div class="document-list-section"><h2>Documents</h2><span>{{ $documents->total() }} {{ \Illuminate\Support\Str::plural('document', $documents->total()) }}</span></div>
        @endif
        @foreach($listDocuments as $doc)
          @php($myShare = $prefix === 'member' && $tab === 'shared' ? $doc->shares->firstWhere('committee_key', $activeCommittee) : null)
          @include('documents._list-row', ['kind' => 'document', 'item' => $doc, 'canShare' => $prefix === 'admin' || auth()->user()->can('share', $doc)])
        @endforeach
      @endif
    </div>
    @else
    @php
      $gridFolders = ($explorerFolders ?? collect())->sortBy('name');
      $gridArchivedFolders = $archivedFolders ?? collect();
      $gridFolderCount = $gridFolders->count() + $gridArchivedFolders->count();
      $gridDocumentCount = $documents->total();
    @endphp
    <div class="document-list docGrid" data-document-grid data-document-view="grid" aria-labelledby="documents-heading">
      @if($gridFolderCount)
        @if($showSectionHeadings)
          <div class="document-list-section"><h2>Folders</h2><span>{{ $gridFolderCount }} {{ \Illuminate\Support\Str::plural('folder', $gridFolderCount) }}</span></div>
        @endif
        @foreach($gridFolders as $child)
          @php($folderMoveAllowed = $prefix === 'member' && $currentFolder && !$currentFolder->isPersonal() && auth()->user()->can('manage', $child) && $child->scope === $currentFolder->scope && $child->committee_key === $currentFolder->committee_key && $child->owner_id === $currentFolder->owner_id && !$child->isRoot())
          @php($folderDropAllowed = $prefix === 'member' && auth()->user()->can('createIn', $child))
          @php($folderDragAllowed = $prefix === 'member' && $folderMoveAllowed)
          @php($folderMeta = $child->isPersonal() ? 'My folders' : ($child->isShared() ? 'Council Shared' : ($committeeAbbr[$child->committee_key] ?? 'Committee')))
          <a class="folder-card docGrid__card explorer-entry" href="{{ route($prefix.'.documents', array_merge(request()->query(), ['folder' => $child->id, 'view' => request('view', 'grid')])) }}" aria-label="Open folder {{ $child->name }}" data-explorer-folder data-explorer-entry data-entry-kind="folder" data-folder-id="{{ $child->id }}" data-folder-name="{{ $child->name }}" data-folder-type="Folder" data-folder-count="{{ $folderCounts[$child->id] ?? 0 }}" data-folder-scope="{{ $child->isPersonal() ? 'My folders' : ($child->isShared() ? 'Council Shared' : ($committeeAbbr[$child->committee_key] ?? 'Committee')) }}" data-folder-created="{{ $child->created_at?->toIso8601String() }}" data-folder-updated-at="{{ $child->updated_at?->toIso8601String() }}" data-folder-location="{{ $currentFolder?->name ?? 'Home' }}" data-pin-url="{{ $prefix === 'member' ? route('member.folders.pin', $child) : '' }}" data-unpin-url="{{ $prefix === 'member' ? route('member.folders.unpin', $child) : '' }}" data-folder-move-url="{{ $folderMoveAllowed ? route('member.folders.move', $child) : '' }}" data-drop-target="{{ $folderDropAllowed ? $child->id : '' }}" draggable="{{ $folderDragAllowed ? 'true' : 'false' }}" data-is-pinned="{{ in_array((int) $child->id, $pinnedFolderIdValues, true) ? 'true' : 'false' }}" data-selected="false" tabindex="0"><span class="folder-card-icon" aria-hidden="true"><x-icon name="folder" /></span><span class="folder-card-copy"><span class="folder-card-name">{{ $child->name }}</span><span class="folder-card-meta">{{ $folderMeta }}</span></span>@include('documents._info-button', ['folder' => true, 'infoUrl' => route($prefix.'.folders.info', $child)])</a>
        @endforeach
        @foreach($gridArchivedFolders as $child)
          <div class="folder-card is-archived explorer-entry" data-explorer-entry data-entry-kind="archived-folder"><span class="folder-card-icon" aria-hidden="true"><x-icon name="folder" /></span><span class="folder-card-copy"><span class="folder-card-name">{{ $child->name }}</span><span class="folder-card-meta">Archived</span></span>@if($canManageFolder ?? false)<form method="POST" action="{{ route($prefix.'.folders.restore', $child) }}" data-confirm data-confirm-title="Restore folder?" data-confirm-message="The folder and its contents become visible again." data-confirm-action="Restore folder" data-confirm-variant="default">@csrf<input type="hidden" name="tab" value="{{ $tab ?? '' }}" /><button type="submit" class="btn btn-small btn-outline">Restore</button></form>@endif</div>
        @endforeach
      @endif
      @if($gridDocumentCount)
        @if($showSectionHeadings)
          <div class="document-list-section"><h2>Documents</h2><span>{{ $gridDocumentCount }} {{ \Illuminate\Support\Str::plural('document', $gridDocumentCount) }}</span></div>
        @endif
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
       <div class="document-empty-compact{{ $hasFilters ? ' is-filtered-empty' : ' is-folder-empty' }}" role="status">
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
