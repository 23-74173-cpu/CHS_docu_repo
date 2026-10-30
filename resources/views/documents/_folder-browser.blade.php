@php
  $prefix = $prefix ?? 'member';
  $folderPath = $currentFolder ? \App\Services\FolderAccess::path($currentFolder) : [];
  $canManage = $currentFolder ? auth()->user()->can('manage', $currentFolder) : false;
  $canGrant = $currentFolder ? auth()->user()->can('grant', $currentFolder) : false;
  $linkTab = in_array($tab ?? '', ['shared', 'queue'], true) ? null : ($tab ?? null);
  $folderState = array_filter(['q' => request('q'), 'committee' => request('committee'), 'type' => request('type'), 'uploader' => request('uploader'), 'status' => request('status'), 'archived' => request('archived'), 'sort' => request('sort'), 'dir' => request('dir')]);
  $personalMode = $currentFolder?->isPersonal() ?? false;
  $isUnfiled = $isUnfiled ?? false;
  $folderLink = fn (int $id) => route($prefix.'.documents', array_merge($folderState, array_filter(['folder' => $id, 'tab' => $linkTab])));
@endphp
<section class="folder-workspace{{ $prefix === 'member' ? ' folder-workspace-member' : '' }}" aria-label="Folder workspace" data-folder-workspace>
  @if($prefix === 'admin')
  <header class="folder-workspace-head">
    <div class="folder-sidebar-head">
      <h2>Folders</h2>
      <p>Committee and shared files, plus your private organization</p>
    </div>
  </header>
  @endif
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
        'folderTree' => $folderTree,
        'folderCounts' => $folderCounts,
      ])
    </aside>
  </details>

  <div class="folder-main" data-folder-content>
    @if($isUnfiled)
      <div class="folder-toolbar">
        <div class="folder-heading">
          <p class="folder-eyebrow">My folders · private to you</p>
          <h2>Unfiled</h2>
          <p class="muted">Documents you can access that have not been placed in any of your personal folders.</p>
        </div>
      </div>
      @include('documents._results', [
        'prefix' => 'member',
        'committeeAbbr' => $committeeAbbr,
        'activeCommittee' => null,
        'tab' => $tab ?? null,
        'resetUrl' => route('member.documents', ['folder' => 'unfiled']),
        'currentFolder' => null,
        'folderScoped' => false,
        'documentMoveTargets' => [],
        'personalMode' => true,
        'personalPlacement' => collect(),
        'personalRoot' => $personalRoot ?? null,
        'currentPersonalFolderId' => null,
        'hasFilters' => false,
        'chips' => [],
      ])
    @elseif($currentFolder)
      <nav class="folder-breadcrumbs" aria-label="Breadcrumb">
        <ol>
          <li><a href="{{ $prefix === 'admin' ? route('admin.documents', array_merge($folderState, ['folder' => 'all'], array_filter(['tab' => $tab ?? null]))) : route('member.documents', array_filter(['tab' => $tab ?? null, 'folder' => 'all'])) }}">{{ $prefix === 'admin' ? 'All documents' : 'All folders' }}</a></li>
          @foreach($folderPath as $crumb)
            <li>
              @if(!$loop->last)
                <a href="{{ $folderLink((int) $crumb->id) }}">{{ $crumb->name }}</a>
              @else
                <span aria-current="page">{{ $crumb->name }}</span>
              @endif
            </li>
          @endforeach
        </ol>
      </nav>

      <div class="folder-toolbar">
        <div class="folder-heading">
          <p class="folder-eyebrow">{{ $personalMode ? 'My folders · private to you' : ($currentFolder->isShared() ? 'Council Shared' : (($committeeAbbr[$currentFolder->committee_key] ?? null) ?: 'Committee folder')) }}</p>
          <h2>{{ $currentFolder->name }}</h2>
          <p class="muted">
          {{ $documents->total() }} {{ \Illuminate\Support\Str::plural('document', $documents->total()) }} in this view
          @if($prefix !== 'admin' && $childFolders->count()) · {{ $childFolders->count() }} {{ \Illuminate\Support\Str::plural('subfolder', $childFolders->count()) }}@endif
          </p>
        </div>
        <div class="folder-actions">
          @if($canManage && !$currentFolder->isArchived())
            <button type="button" class="btn btn-small btn-primary" data-open-modal="folderCreateModal"><x-icon name="plus" />New folder</button>
          @endif
          @if($canManage && !$currentFolder->isRoot() && !$currentFolder->isArchived())
            <button type="button" class="btn btn-small btn-outline" data-open-modal="folderRenameModal">Rename</button>
            @if($folderMoveTargets !== [])
              <button type="button" class="btn btn-small btn-outline" data-open-modal="folderMoveModal">Move</button>
            @endif
          @endif
          @if($canManage && $prefix !== 'admin')
            <a class="btn btn-small btn-quiet" href="{{ request()->fullUrlWithQuery(['archived' => $showArchived ? null : 1]) }}">
              {{ $showArchived ? 'Hide archived' : 'Show archived' }}
            </a>
          @endif
        </div>
      </div>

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

      @if($childFolders->count() || $archivedFolders->count())
        <div class="folder-grid" aria-label="Subfolders">
          @foreach($childFolders as $child)
            <a class="folder-card" href="{{ $folderLink((int) $child->id) }}">
              <span class="folder-card-icon" aria-hidden="true"><x-icon name="documents" /></span>
              <span class="folder-card-copy">
                <span class="folder-card-name">{{ $child->name }}</span>
                <span class="folder-card-meta">{{ $folderCounts[$child->id] ?? 0 }} {{ \Illuminate\Support\Str::plural('document', $folderCounts[$child->id] ?? 0) }}</span>
              </span>
              <x-icon name="chevron" />
            </a>
          @endforeach
          @foreach($archivedFolders as $child)
            <div class="folder-card is-archived">
              <span class="folder-card-icon" aria-hidden="true"><x-icon name="documents" /></span>
              <span class="folder-card-copy">
                <span class="folder-card-name">{{ $child->name }}</span>
                <span class="folder-card-meta">Archived</span>
              </span>
              @if($canManage)
                <form method="POST" action="{{ route($prefix.'.folders.restore', $child) }}"
                  data-confirm
                  data-confirm-title="Restore folder?"
                  data-confirm-message="The folder and its contents become visible again."
                  data-confirm-action="Restore folder"
                  data-confirm-variant="default">
                  @csrf
                  <input type="hidden" name="tab" value="{{ $tab ?? '' }}" />
                  <button type="submit" class="btn btn-small btn-outline">Restore</button>
                </form>
              @endif
            </div>
          @endforeach
        </div>
      @else
        <p class="folder-empty-note">{{ $personalMode ? 'No personal subfolders here yet. Create one to organize your view.' : 'No subfolders here yet. Create one to organize these files.' }}</p>
      @endif

      @include('documents._results', [
        'prefix' => $prefix,
        'activeCommittee' => null,
        'tab' => $tab ?? null,
        'resetUrl' => route($prefix.'.documents', array_filter([
          'folder' => $currentFolder->id,
          'tab' => $tab ?? null,
          'sort' => request('sort'),
          'dir' => request('dir'),
        ])),
        'currentFolder' => $currentFolder,
        'folderScoped' => true,
        'documentMoveTargets' => $personalMode ? [] : $documentMoveTargets,
        'personalMode' => $personalMode,
        'personalPlacement' => $personalPlacement ?? collect(),
        'personalRoot' => $personalRoot ?? null,
        'currentPersonalFolderId' => $personalMode && ! $currentFolder->isRoot() ? $currentFolder->id : null,
        'personalRootId' => $personalRoot->id ?? null,
        'hasFilters' => $hasFilters ?? false,
        'chips' => [],
      ])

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
            <p class="folder-eyebrow">All documents</p>
            <h2>Every document</h2>
          </div>
        </div>
        @include('documents._results', [
          'prefix' => $prefix,
          'committeeAbbr' => $committeeAbbr,
          'activeCommittee' => null,
          'tab' => $tab ?? null,
          'resetUrl' => route($prefix.'.documents', array_filter(['folder' => 'all', 'q' => request('q'), 'committee' => request('committee'), 'type' => request('type'), 'uploader' => request('uploader'), 'status' => request('status'), 'archived' => request('archived'), 'sort' => request('sort'), 'dir' => request('dir')])),
          'currentFolder' => null,
          'folderScoped' => false,
          'documentMoveTargets' => [],
          'personalMode' => false,
          'hasFilters' => $hasFilters ?? false,
          'chips' => [],
        ])
      @else
        <div class="folder-toolbar">
          <div class="folder-heading">
            <p class="folder-eyebrow">All folders</p>
            <h2>Every committee file</h2>
            <p class="muted">Select a committee, Council Shared, or My folders location to browse files.</p>
          </div>
        </div>
      @endif
    @endif
  </div>
</section>

@include('documents._folder-modals', [
  'prefix' => $prefix,
  'tab' => $tab ?? null,
  'currentFolder' => $currentFolder,
  'canManage' => $canManage,
  'folderMoveTargets' => $folderMoveTargets,
])

{{--
  Desktop (>=900px) keeps Locations permanently visible; narrow viewports
  collapse the pane behind the summary. The markup stays expanded without JS.
--}}
