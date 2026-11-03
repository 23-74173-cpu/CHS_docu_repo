@php
  $prefix = $prefix ?? 'member';
  $folderPath = $currentFolder ? \App\Services\FolderAccess::path($currentFolder) : [];
  $canManage = $currentFolder ? auth()->user()->can('manage', $currentFolder) : false;
  $canGrant = $currentFolder ? auth()->user()->can('grant', $currentFolder) : false;
  $activeCommittee = $activeCommittee ?? null;
  $folderState = array_filter(['q' => request('q'), 'committee' => request('committee'), 'type' => request('type'), 'uploader' => request('uploader'), 'status' => request('status'), 'archived' => request('archived'), 'sort' => request('sort'), 'dir' => request('dir')]);
  $view = request()->query('view', 'grid') === 'grid' ? 'grid' : 'list';
  $viewChoices = ['grid' => 'Icons', 'list' => 'List'];
  $sort = request()->query('sort', 'created_at');
  $direction = request()->query('dir', 'desc') === 'asc' ? 'asc' : 'desc';
  $sortKey = $sort === 'date' ? 'created_at' : $sort;
  $sortUrl = fn (string $key) => request()->fullUrlWithQuery(['sort' => $key === 'created_at' ? 'date' : $key, 'dir' => $sortKey === $key ? ($direction === 'desc' ? 'asc' : 'desc') : 'desc', 'view' => $view]);
  $sizeSortUrl = request()->fullUrlWithQuery(['sort' => 'size', 'dir' => $sortKey === 'size' ? ($direction === 'desc' ? 'asc' : 'desc') : 'desc', 'view' => $view]);
  $exportUrl = $prefix === 'admin' ? route('admin.documents.export', collect(request()->query())->except('page')->all()) : null;
  $archivedUrl = $prefix === 'admin' ? route('admin.documents', collect(request()->query())->except(['archived', 'page'])->all() + (!empty($archived) ? [] : ['archived' => 1])) : null;
  $memberArchivedFolderUrl = !empty($showArchived)
      ? route('member.documents', collect(request()->query())->except(['archived', 'page'])->all())
      : request()->fullUrlWithQuery(['archived' => 1]);
  $committees = $committees ?? [];
  $typeKinds = $typeKinds ?? [];
  $uploaders = $uploaders ?? collect();
  $statuses = $statuses ?? [];
  $personalMode = $currentFolder?->isPersonal() ?? false;
  $isUnfiled = $isUnfiled ?? false;
  $canUploadWorkspace = $prefix === 'admin'
      || ($prefix === 'member' && (!$isUnfiled && (($currentFolder && auth()->user()->can('acceptDocument', $currentFolder)) || (!$currentFolder && $activeCommittee !== null && auth()->user()->can('upload', [\App\Models\Document::class, $activeCommittee])))));
  $folderLink = fn (int $id) => route($prefix.'.documents', array_merge($folderState, array_filter(['folder' => $id, 'tab' => ($prefix === 'member' && in_array($tab ?? '', ['shared', 'queue'], true)) ? null : ($tab ?? null), 'view' => $view])));
  $canCreateInWorkspace = $currentFolder && $canManage && !$currentFolder->isArchived();
  $pinnedFolderIds = ($pinnedFolderIds ?? ($pinnedFolders ?? collect())->pluck('id'))->map(fn ($id) => (int) $id)->all();
  $explorerFolders = $explorerFolders ?? collect();
  $archivedFolders = $archivedFolders ?? collect();
  $canManageFolder = $canManage;
@endphp
<section class="folder-workspace{{ $prefix === 'member' ? ' folder-workspace-member' : '' }}" aria-label="Folder workspace" data-folder-workspace data-workspace-prefix="{{ $prefix }}" data-workspace-csrf="{{ csrf_token() }}">
  <details class="folder-locations" id="folderLocations" open>
    <summary class="folder-locations-summary">
      <span>Locations</span>
      <x-icon name="chevron" />
    </summary>
    <aside class="folder-sidebar">
      @include('documents._folder-nav', [
        'prefix' => $prefix,
        'tab' => $tab ?? null,
        'currentFolder' => $currentFolder,
        'folderRoots' => $folderRoots,
        'personalRoot' => $personalRoot ?? null,
        'folderRoot' => $folderRoot,
        'folderTree' => [],
        'folderCounts' => $folderCounts,
        'pinnedFolders' => $pinnedFolders ?? collect(),
      ])
    </aside>
  </details>

  <div class="folder-main" data-folder-content>
    <h1 class="visually-hidden">{{ !empty($archived) ? 'Archived documents' : 'Documents' }}</h1>
    <span class="visually-hidden" data-selection-announcement role="status" aria-live="polite" aria-atomic="true"></span>
    <div data-explorer-folder-chrome>
    <nav class="explorer-address" aria-label="Documents toolbar">
      <div class="explorer-history" aria-label="Folder navigation">
        <button type="button" class="explorer-icon-button" aria-label="Go back" title="Go back" data-history-back disabled><x-icon name="chevron-left" /></button>
        <button type="button" class="explorer-icon-button" aria-label="Go forward" title="Go forward" data-history-forward disabled><x-icon name="chevron-right" /></button>
      </div>
      <div class="explorer-path-bar" data-explorer-path-bar>
       <ol class="folder-breadcrumbs folder-breadcrumbs-list" data-explorer-breadcrumbs aria-label="Folder path">
        @if(($isUnfiled ?? false) && $prefix === 'member')
          <li><a href="{{ route('member.documents', array_filter(['folder' => 'all', 'tab' => $tab ?? null, 'view' => $view, 'q' => request('q'), 'type' => request('type')])) }}">All folders</a></li>
          <li><a href="{{ route('member.documents', array_filter(['folder' => 'personal', 'tab' => $tab ?? null, 'view' => $view, 'q' => request('q'), 'type' => request('type')])) }}">My folders</a></li>
          <li><span aria-current="page">Unfiled</span></li>
    @elseif($currentFolder)
           <li><a class="explorer-home-link" href="{{ route($prefix.'.documents', array_merge($folderState, ['folder' => $prefix === 'member' ? 'home' : 'all'], array_filter(['tab' => $tab ?? null, 'view' => $view]))) }}"><x-icon name="home" />Home</a></li>
          @foreach($folderPath as $crumb)
            <li>@if(!$loop->last)<a href="{{ $folderLink((int) $crumb->id) }}">{{ $crumb->name }}</a>@else<span aria-current="page">{{ $crumb->name }}</span>@endif</li>
          @endforeach
        @elseif($prefix === 'admin')
          <li><span class="explorer-home-label" aria-current="page"><x-icon name="home" />Home</span></li>
        @elseif($prefix === 'member' && $activeCommittee)
          <li><span class="explorer-home-label" aria-current="page"><x-icon name="home" />Home</span></li>
        @else
          <li><span class="explorer-home-label" aria-current="page"><x-icon name="home" />Home</span></li>
        @endif
      </ol>
      <form method="GET" action="{{ route($prefix.'.documents') }}" class="document-path-search" role="search" aria-label="Search documents" data-document-search hidden>
          @if($prefix === 'member')<input type="hidden" name="tab" value="{{ $tab ?? 'draft' }}" />@endif
          @if(request()->filled('folder'))<input type="hidden" name="folder" value="{{ request('folder') }}" />@elseif($prefix === 'member')<input type="hidden" name="folder" value="home" />@endif
          <input type="hidden" name="view" value="{{ $view }}" data-view-input />
          @if(request()->filled('type'))<input type="hidden" name="type" value="{{ request('type') }}" />@endif
          @if(request()->filled('committee'))<input type="hidden" name="committee" value="{{ request('committee') }}" />@endif
          @if(request()->filled('uploader'))<input type="hidden" name="uploader" value="{{ request('uploader') }}" />@endif
          @if(request()->filled('status'))<input type="hidden" name="status" value="{{ request('status') }}" />@endif
          @if(request()->filled('sort'))<input type="hidden" name="sort" value="{{ request('sort') }}" />@endif
          @if(request()->filled('dir'))<input type="hidden" name="dir" value="{{ request('dir') }}" />@endif
          @if(!empty($archived))<input type="hidden" name="archived" value="1" />@endif
          <label class="visually-hidden" for="explorer-document-search">Search this location</label>
          <span class="document-search-prefix" aria-hidden="true"><x-icon name="home" />{{ $currentFolder?->name ?? 'Home' }}</span>
          <input id="explorer-document-search" type="search" name="q" value="{{ request('q') }}" placeholder="Search this location" />
        </form>
      <details class="explorer-menu explorer-actions-menu" data-actions-menu>
        <summary class="explorer-icon-button" aria-label="Location actions" title="Location actions"><x-icon name="more-vertical" /></summary>
        <div class="explorer-menu-popover">
          @if($canCreateInWorkspace)
            <button type="button" data-open-modal="folderCreateModal"><x-icon name="plus" />New folder</button>
          @endif
          @if($canManage && $currentFolder && !$currentFolder->isRoot() && !$currentFolder->isArchived())
            <button type="button" data-open-modal="folderRenameModal"><x-icon name="edit" />Rename folder</button>
            @if($folderMoveTargets !== [])
              <button type="button" data-open-modal="folderMoveModal"><x-icon name="folder" />Move folder</button>
            @endif
          @endif
          @if($canUploadWorkspace)
            <button type="button" data-open-modal="uploadModal"><x-icon name="upload" />Upload document</button>
          @endif
          <button type="button" data-workspace-refresh><x-icon name="refresh" />Refresh</button>
          <button type="button" data-copy-location><x-icon name="copy" />Copy location</button>
          <button type="button" data-select-all disabled><x-icon name="check" />Select all</button>
          <button type="button" data-open-properties disabled><x-icon name="info" />Properties</button>
          @if($prefix === 'admin')
            <a href="{{ $exportUrl }}"><x-icon name="download" />Export CSV</a>
            <a href="{{ $archivedUrl }}"><x-icon name="archive" />{{ !empty($archived) ? 'Active documents' : 'Archived documents' }}</a>
          @elseif($prefix === 'member' && $currentFolder && $canManage)
            <a href="{{ $memberArchivedFolderUrl }}"><x-icon name="archive" />{{ !empty($showArchived) ? 'Hide archived folders' : 'Archived folders' }}</a>
          @endif
        </div>
      </details>
      </div>
      <div class="explorer-toolbar-actions">
      <div class="explorer-view-controls" role="group" aria-label="Document view">
        @foreach($viewChoices as $viewKey => $viewLabel)
          <button type="button" class="explorer-view-toggle{{ $view === $viewKey ? ' is-active' : '' }}" data-document-view="{{ $viewKey }}" aria-label="{{ $viewLabel }} view" title="{{ $viewLabel }} view" aria-pressed="{{ $view === $viewKey ? 'true' : 'false' }}"><x-icon :name="$viewKey === 'grid' ? 'grid' : 'list'" /></button>
        @endforeach
      </div>
      <details class="explorer-view-menu" data-view-menu>
        <summary class="explorer-toolbar-button" aria-label="View options" title="View options"><x-icon name="sliders" /></summary>
        <div class="explorer-menu-popover explorer-view-popover">
          <label for="documentSort-{{ $prefix }}-{{ $currentFolder?->id ?? 'all' }}">Sort by</label>
          <select id="documentSort-{{ $prefix }}-{{ $currentFolder?->id ?? 'all' }}" data-document-sort aria-label="Sort documents">
            <option value="{{ $sortUrl('title') }}" @selected($sortKey === 'title')>Name</option>
            <option value="{{ $sortUrl('created_at') }}" @selected($sortKey === 'created_at')>Date uploaded</option>
            @if($prefix === 'member')
              <option value="{{ $sizeSortUrl }}" @selected($sortKey === 'size')>Size</option>
            @endif
          </select>
          <label for="explorerIconSize-{{ $prefix }}">Icon size</label>
          <select id="explorerIconSize-{{ $prefix }}" data-icon-size aria-label="Icon size">
            @foreach(['small' => 'Small', 'normal' => 'Medium', 'large' => 'Large'] as $sizeKey => $sizeLabel)
              <option value="{{ $sizeKey }}" @selected($sizeKey === (request()->cookie('uim_document_icon_size') ?? 'normal'))>{{ $sizeLabel }}</option>
            @endforeach
          </select>
          @if($prefix === 'admin')
            <form method="GET" action="{{ route('admin.documents') }}" class="document-filter-form explorer-options-filters" id="documentFilters" aria-controls="documentResults" data-document-filter>
              <input type="hidden" name="q" value="{{ request('q') }}" />
              @if(request()->filled('sort'))<input type="hidden" name="sort" value="{{ request('sort') }}" />@endif
              @if(request()->filled('dir'))<input type="hidden" name="dir" value="{{ request('dir') }}" />@endif
              @if(request()->filled('folder'))<input type="hidden" name="folder" value="{{ request('folder') }}" />@endif
              <input type="hidden" name="view" value="{{ $view }}" data-view-input />
              @if(!empty($archived))<input type="hidden" name="archived" value="1" />@endif
              <fieldset class="document-filter-fields"><legend>Filter documents</legend>
                <div class="field"><label for="committee-{{ $prefix }}">Committee</label><select id="committee-{{ $prefix }}" name="committee"><option value="">All committees</option>@foreach($committees ?? [] as $id => $label)<option value="{{ $id }}" @selected(request('committee') === $id)>{{ $label }}</option>@endforeach</select></div>
                <div class="field"><label for="type-{{ $prefix }}">Type</label><select id="type-{{ $prefix }}" name="type"><option value="">All types</option>@foreach($typeKinds ?? [] as $kind => $label)<option value="{{ $kind }}" @selected(request('type') === $kind)>{{ $label }}</option>@endforeach</select></div>
                <div class="field"><label for="uploader-{{ $prefix }}">Uploader</label><select id="uploader-{{ $prefix }}" name="uploader"><option value="">Anyone</option>@foreach($uploaders ?? [] as $u)<option value="{{ $u->id }}" @selected((string) request('uploader') === (string) $u->id)>{{ $u->name }}</option>@endforeach</select></div>
                <div class="field"><label for="status-{{ $prefix }}">Status</label><select id="status-{{ $prefix }}" name="status"><option value="">All statuses</option>@foreach($statuses ?? [] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst(str_replace('_', ' ', $s)) }}</option>@endforeach</select></div>
              </fieldset>
            </form>
          @elseif(!in_array($tab ?? '', ['shared', 'queue'], true))
            <form method="GET" action="{{ route('member.documents') }}" class="document-filter-form explorer-options-filters" id="documentFilters" aria-controls="documentResults" data-document-filter>
              <input type="hidden" name="tab" value="{{ $tab ?? 'draft' }}" />
              @if(request()->filled('folder'))<input type="hidden" name="folder" value="{{ request('folder') }}" />@endif
              <input type="hidden" name="q" value="{{ request('q') }}" />
              <input type="hidden" name="view" value="{{ $view }}" data-view-input />
              <fieldset class="document-filter-fields"><legend>Filter documents</legend><div class="field"><label for="type-{{ $prefix }}">Type</label><select id="type-{{ $prefix }}" name="type"><option value="">All types</option>@foreach($typeKinds ?? [] as $kind => $label)<option value="{{ $kind }}" @selected(request('type') === $kind)>{{ $label }}</option>@endforeach</select></div></fieldset>
            </form>
          @endif
        </div>
      </details>
      </div>
      </nav>
    <div class="explorer-selection-bar" data-explorer-selection hidden>
      <span data-selection-count>0 selected</span>
      <button type="button" data-selection-properties>Properties</button>
      <button type="button" data-selection-clear>Clear selection</button>
    </div>
    <aside class="explorer-properties" data-explorer-properties hidden aria-live="polite" aria-label="Properties" tabindex="-1">
      <div class="explorer-properties-head"><h3 data-properties-title>Properties</h3><button type="button" class="explorer-icon-button" aria-label="Close properties" data-close-properties><x-icon name="x" /></button></div>
      <dl data-properties-fields></dl>
    </aside>
    @if($prefix === 'member' && in_array($tab ?? '', ['shared', 'queue'], true))
      @fragment('document-results')
        @include('documents._results', [
            'prefix' => 'member',
            'committeeAbbr' => $committeeAbbr,
            'activeCommittee' => $activeCommittee,
            'tab' => $tab,
            'resetUrl' => route('member.documents', array_filter(['tab' => $tab, 'view' => $view])),
            'currentFolder' => null,
            'folderScoped' => false,
            'documentMoveTargets' => [],
            'personalMode' => false,
            'hasFilters' => $hasFilters ?? false,
            'chips' => [],
            'otherCommittees' => $otherCommittees ?? [],
            'executives' => $executives ?? collect(),
            'explorerFolders' => collect(),
            'folderCounts' => $folderCounts,
            'pinnedFolderIds' => $pinnedFolderIds,
            'inExplorerWorkspace' => true,
        ])
      @endfragment
    @elseif($isUnfiled)
      <h2 class="visually-hidden">Unfiled</h2>
      @include('documents._results', [
        'prefix' => 'member',
        'committeeAbbr' => $committeeAbbr,
        'activeCommittee' => null,
        'tab' => $tab ?? null,
        'resetUrl' => route('member.documents', array_filter(['folder' => 'unfiled', 'tab' => $tab ?? null, 'view' => $view])),
        'currentFolder' => null,
        'folderScoped' => false,
        'documentMoveTargets' => [],
        'personalMode' => true,
        'personalPlacement' => collect(),
        'personalRoot' => $personalRoot ?? null,
        'currentPersonalFolderId' => null,
        'hasFilters' => false,
        'chips' => [],
        'archived' => $archived ?? false,
        'otherCommittees' => $otherCommittees ?? [],
        'executives' => $executives ?? collect(),
        'explorerFolders' => collect(),
        'folderCounts' => $folderCounts,
        'pinnedFolderIds' => $pinnedFolderIds,
        'inExplorerWorkspace' => true,
      ])
      @elseif($currentFolder)
      <h2 class="visually-hidden">{{ $currentFolder->name }}</h2>

      @if($currentFolder->isArchived())
        <div class="folder-archived-banner" role="status">
          <div>
            <strong>This folder is archived.</strong>
            <p>Its contents are hidden from normal browsing until it is restored.</p>
          </div>
          @if($canManage)
            <form method="POST" action="{{ route($prefix.'.folders.restore', $currentFolder) }}"
              data-confirm
              data-confirm-title="Restore folder?"
              data-confirm-message="The folder and its contents become visible again."
              data-confirm-action="Restore folder"
              data-confirm-variant="default">
              @csrf
              <input type="hidden" name="tab" value="{{ $tab ?? '' }}" />
              <button type="submit" class="btn btn-small btn-primary">Restore folder</button>
            </form>
          @endif
        </div>
      @endif

      @fragment('document-results')
      @include('documents._results', [
        'prefix' => $prefix,
        'committeeAbbr' => $committeeAbbr,
        'activeCommittee' => $activeCommittee,
        'activeCommittee' => null,
        'tab' => $tab ?? null,
        'resetUrl' => route($prefix.'.documents', array_filter([
          'folder' => $currentFolder->id,
          'tab' => $tab ?? null,
          'sort' => request('sort'),
          'dir' => request('dir'),
          'view' => $view,
        ])),
        'currentFolder' => $currentFolder,
        'folderScoped' => true,
        'documentMoveTargets' => $personalMode ? [] : $documentMoveTargets,
        'committeeAbbr' => $committeeAbbr,
        'activeCommittee' => $activeCommittee,
        'folderCounts' => $folderCounts,
        'explorerFolders' => $explorerFolders,
        'archivedFolders' => $archivedFolders,
        'canManageFolder' => $canManage,
        'personalMode' => $personalMode,
        'personalPlacement' => $personalPlacement ?? collect(),
        'personalRoot' => $personalRoot ?? null,
        'currentPersonalFolderId' => $personalMode && ! $currentFolder->isRoot() ? $currentFolder->id : null,
        'personalRootId' => $personalRoot->id ?? null,
        'hasFilters' => $hasFilters ?? false,
        'chips' => [],
        'archived' => $archived ?? false,
        'otherCommittees' => $otherCommittees ?? [],
        'executives' => $executives ?? collect(),
        'pinnedFolderIds' => $pinnedFolderIds,
        'inExplorerWorkspace' => true,
      ])
      @endfragment
      @if(($folderActivities ?? collect())->isNotEmpty())
        <details class="folder-activity">
          <summary>Recent folder activity <span>{{ $folderActivities->count() }}</span></summary>
          <ol class="ui-history">
            @foreach($folderActivities as $activity)
              @php($activityNote = match ($activity->action) {
                \App\Models\FolderActivity::CREATED => 'Folder created.',
                \App\Models\FolderActivity::RENAMED => 'Folder renamed.',
                \App\Models\FolderActivity::MOVED => !empty($activity->meta['document_id'])
                    ? 'A document moved into this folder.'
                    : 'Folder moved to a new parent.',
                \App\Models\FolderActivity::ARCHIVED => 'Folder archived; contents hidden until restored.',
                \App\Models\FolderActivity::RESTORED => 'Folder restored to active folders.',
                \App\Models\FolderActivity::DELETED => 'Empty folder deleted.',
                \App\Models\FolderActivity::GRANTED => 'Council Shared access updated.',
                \App\Models\FolderActivity::REVOKED => 'Council Shared access revoked.',
                default => \Illuminate\Support\Str::headline($activity->action).'.',
              })
              <x-ui.history-entry
                :title="\Illuminate\Support\Str::headline($activity->action)"
                :time="$activity->created_at->diffForHumans()"
                :actor="$activity->user?->name ?? 'Former member'"
                :note="$activityNote" />
            @endforeach
          </ol>
        </details>
      @endif

      @if($canManage && !$currentFolder->isRoot() && !$currentFolder->isArchived())
        <details class="folder-danger">
          <summary>Folder actions</summary>
          <div class="folder-danger-grid">
            <form method="POST" action="{{ route($prefix.'.folders.archive', $currentFolder) }}"
              data-confirm
              data-confirm-title="Archive folder?"
              data-confirm-message="The folder and its contents are hidden until restored. Documents and approval states are not changed."
              data-confirm-action="Archive folder"
              data-confirm-variant="warning">
              @csrf
              <input type="hidden" name="tab" value="{{ $tab ?? '' }}" />
              <button type="submit" class="btn btn-small btn-outline">Archive folder</button>
            </form>
            <form method="POST" action="{{ route($prefix.'.folders.destroy', $currentFolder) }}"
              data-confirm
              data-confirm-title="Delete empty folder?"
              data-confirm-message="Only an empty folder can be deleted. This cannot be undone."
              data-confirm-action="Delete folder"
              data-confirm-variant="danger">
              @csrf
              @method('DELETE')
              <input type="hidden" name="tab" value="{{ $tab ?? '' }}" />
              <button type="submit" class="btn btn-small btn-danger">Delete empty folder</button>
            </form>
          </div>
        </details>
      @endif

      @if($canGrant)
        <details class="folder-shared-access">
          <summary>Council Shared access</summary>
          <p class="muted">Only these explicit grants can see Council Shared. A grant never shares the documents inside it; each document still follows its own approval and share rules.</p>
          <div class="folder-grant-list">
            @forelse($sharedGrants as $grant)
              <div class="folder-grant-row">
                <div>
                  <strong>{{ $grant->user?->name ?? ($committeeAbbr[$grant->committee_key] ?? strtoupper((string) $grant->committee_key)) }}</strong>
                  <span class="muted">{{ $grant->user ? 'User grant' : 'Committee grant' }} · {{ $grant->can_manage ? 'Can manage' : 'Can view' }}{{ $grant->expires_at ? ' · Expires '.$grant->expires_at->format('M j, Y') : '' }}</span>
                </div>
                <form method="POST" action="{{ route($prefix.'.folders.grants.destroy', [$currentFolder, $grant]) }}"
                  data-confirm
                  data-confirm-title="Revoke shared access?"
                  data-confirm-message="The recipient loses access to Council Shared immediately. Document access is unchanged."
                  data-confirm-action="Revoke access"
                  data-confirm-variant="danger">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-small btn-danger">Revoke</button>
                </form>
              </div>
            @empty
              <p class="muted">No explicit grants yet. Only administrators can see Council Shared.</p>
            @endforelse
          </div>
          <div class="folder-grant-forms">
            <form method="POST" action="{{ route($prefix.'.folders.grants.store', $currentFolder) }}" class="folder-grant-form"
              data-confirm
              data-confirm-title="Grant user access?"
              data-confirm-message="This user can see Council Shared. It does not grant access to any document."
              data-confirm-action="Grant access"
              data-confirm-variant="default">
              @csrf
              <input type="hidden" name="subject_type" value="user" />
              <h3>Grant a user</h3>
              <div class="field"><label for="grant-user">User</label><select id="grant-user" name="subject" required><option value="">Select a user</option>@foreach($sharedUsers as $u)<option value="{{ $u->id }}">{{ $u->name }} · {{ $u->email }}</option>@endforeach</select></div>
              <label class="document-check"><input type="checkbox" name="can_manage" value="1" /><span><strong>Can manage</strong><small>Create, rename, move and archive folders in Council Shared.</small></span></label>
              <div class="field"><label for="grant-user-expiry">Expiry (optional)</label><input id="grant-user-expiry" type="date" name="expires_at" min="{{ now()->addDay()->format('Y-m-d') }}" /></div>
              <button type="submit" class="btn btn-small btn-primary">Grant user access</button>
            </form>
            <form method="POST" action="{{ route($prefix.'.folders.grants.store', $currentFolder) }}" class="folder-grant-form"
              data-confirm
              data-confirm-title="Grant committee access?"
              data-confirm-message="Active members of this committee can see Council Shared. It does not grant access to any document."
              data-confirm-action="Grant access"
              data-confirm-variant="default">
              @csrf
              <input type="hidden" name="subject_type" value="committee" />
              <h3>Grant a committee</h3>
              <div class="field"><label for="grant-committee">Committee</label><select id="grant-committee" name="subject" required><option value="">Select a committee</option>@foreach($sharedCommittees as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></div>
              <label class="document-check"><input type="checkbox" name="can_manage" value="1" /><span><strong>Can manage</strong><small>Active committee members can organize Council Shared.</small></span></label>
              <div class="field"><label for="grant-committee-expiry">Expiry (optional)</label><input id="grant-committee-expiry" type="date" name="expires_at" min="{{ now()->addDay()->format('Y-m-d') }}" /></div>
              <button type="submit" class="btn btn-small btn-primary">Grant committee access</button>
            </form>
          </div>
        </details>
      @endif
    @else
      @if($prefix === 'admin')
        <div class="folder-toolbar">
          <div class="folder-heading">
            <p class="folder-eyebrow">Home</p>
            <h2>Home</h2>
          </div>
        </div>
        @include('documents._results', [
          'prefix' => $prefix,
          'committeeAbbr' => $committeeAbbr,
          'activeCommittee' => $activeCommittee,
          'committeeAbbr' => $committeeAbbr,
          'activeCommittee' => null,
          'tab' => $tab ?? null,
          'resetUrl' => route($prefix.'.documents', array_filter(['folder' => 'all', 'q' => request('q'), 'committee' => request('committee'), 'type' => request('type'), 'uploader' => request('uploader'), 'status' => request('status'), 'archived' => request('archived'), 'sort' => request('sort'), 'dir' => request('dir'), 'view' => $view])),
          'currentFolder' => null,
          'folderScoped' => false,
          'documentMoveTargets' => [],
          'personalMode' => false,
          'hasFilters' => $hasFilters ?? false,
          'chips' => [],
          'archived' => $archived ?? false,
          'otherCommittees' => $otherCommittees ?? [],
          'executives' => $executives ?? collect(),
          'explorerFolders' => $explorerFolders,
          'folderCounts' => $folderCounts,
          'pinnedFolderIds' => $pinnedFolderIds,
          'archivedFolders' => $archivedFolders,
          'canManageFolder' => $canManage,
          'inExplorerWorkspace' => true,
        ])
      @else
        <h2 class="visually-hidden">All folders</h2>
        @fragment('document-results')
        @include('documents._results', [
          'prefix' => $prefix,
          'committeeAbbr' => $committeeAbbr,
          'activeCommittee' => $activeCommittee,
          'tab' => $tab ?? null,
          'resetUrl' => route($prefix.'.documents', array_filter(['folder' => 'all', 'tab' => $tab ?? null, 'view' => $view])),
          'currentFolder' => null,
          'folderScoped' => false,
          'documentMoveTargets' => [],
          'personalMode' => false,
          'hasFilters' => $hasFilters ?? false,
          'chips' => [],
          'archived' => $archived ?? false,
          'otherCommittees' => $otherCommittees ?? [],
          'executives' => $executives ?? collect(),
          'explorerFolders' => $explorerFolders,
          'folderCounts' => $folderCounts,
          'pinnedFolderIds' => $pinnedFolderIds,
          'archivedFolders' => $archivedFolders,
          'canManageFolder' => $canManage,
          'inExplorerWorkspace' => true,
        ])
         @endfragment
      @endif
    @endif
    </div>
  </div>
</section>

@if($currentFolder)
  @include('documents._folder-modals', [
    'prefix' => $prefix,
    'tab' => $tab ?? null,
    'currentFolder' => $currentFolder,
    'canManage' => $canManage,
    'folderMoveTargets' => $folderMoveTargets,
  ])
@endif

{{--
  Desktop (>=900px) keeps Locations permanently visible; narrow viewports
  collapse the pane behind the summary. The markup stays expanded without JS.
--}}
