@php($personalMode = $currentFolder?->isPersonal() ?? false)
@if($currentFolder && $canManage)
  <x-modal id="folderCreateModal" title="New folder" size="small" data-form-recovery-scope>
    <form method="POST" action="{{ route($prefix.'.folders.store') }}">
      @csrf
      <input type="hidden" name="parent_id" value="{{ $currentFolder->id }}" />
      <input type="hidden" name="tab" value="{{ $tab ?? '' }}" />
      <div class="field">
        <label for="folder-name">Folder name</label>
        <input id="folder-name" type="text" name="name" required maxlength="120" data-character-count autocomplete="off" placeholder="Meeting minutes" aria-describedby="folder-name-help" />
        <p class="field-hint" id="folder-name-help">Required. Use a short, distinct name such as “Meeting minutes — November 2026”. A folder organizes files; it does not grant access to them.</p>
      </div>
      <div class="uim-modal-foot">
        <button type="button" class="btn btn-quiet" data-close-modal>Cancel</button>
        <button type="submit" class="btn btn-primary"><x-icon name="plus" />Create folder</button>
      </div>
    </form>
  </x-modal>
  @if(!$currentFolder->isRoot())
    <x-modal id="folderRenameModal" title="Rename folder" size="small" data-form-recovery-scope>
      <form method="POST" action="{{ route($prefix.'.folders.update', $currentFolder) }}"
        @unless($personalMode) data-confirm @endunless data-confirm-review="fields" data-confirm-record="{{ $currentFolder->name }}"
        data-confirm-title="Rename folder?"
        data-confirm-message="{{ $personalMode ? 'This changes only how the document is organized in your personal view.' : 'The folder name changes for everyone who can see this workspace.' }}"
        data-confirm-action="Save name"
        data-confirm-variant="default">
        @csrf
        @method('PUT')
        <input type="hidden" name="tab" value="{{ $tab ?? '' }}" />
        <input type="hidden" name="updated_at" value="{{ $currentFolder->updated_at?->toIso8601String() }}" />
        <div class="field">
          <label for="folder-rename">Folder name</label>
          <input id="folder-rename" type="text" name="name" value="{{ $currentFolder->name }}" required maxlength="120" data-character-count aria-describedby="folder-rename-help" />
          <p class="field-hint" id="folder-rename-help">Required. Choose a distinct name within this parent folder. Renaming does not change document ownership or access.</p>
        </div>
        <div class="uim-modal-foot">
          <button type="button" class="btn btn-quiet" data-close-modal>Cancel</button>
          <button type="submit" class="btn btn-primary">Save name</button>
        </div>
      </form>
    </x-modal>

    @if($folderMoveTargets !== [])
      <x-modal id="folderMoveModal" title="Move folder" size="small" data-form-recovery-scope>
        <form method="POST" action="{{ route($prefix.'.folders.move', $currentFolder) }}"
          data-confirm data-confirm-review="fields" data-confirm-record="{{ $currentFolder->name }}"
          data-confirm-title="Move folder?"
          data-confirm-message="The folder and its contents move under the selected parent. Document access does not change."
          data-confirm-action="Move folder"
          data-confirm-variant="default">
          @csrf
          <input type="hidden" name="tab" value="{{ $tab ?? '' }}" />
          <input type="hidden" name="updated_at" value="{{ $currentFolder->updated_at?->toIso8601String() }}" />
          <div class="field">
            <label for="folder-parent">New parent folder</label>
            <select id="folder-parent" name="parent_id" required>
              @foreach($folderMoveTargets as $target)
                <option value="{{ $target->id }}">{{ $target->name }}</option>
              @endforeach
            </select>
          </div>
          <div class="uim-modal-foot">
            <button type="button" class="btn btn-quiet" data-close-modal>Cancel</button>
            <button type="submit" class="btn btn-primary">Move folder</button>
          </div>
        </form>
      </x-modal>
    @endif
  @endif
@endif
