{{-- Member create/edit form rendered inside the member index modal. --}}
<x-modal id="memberModal" title="{{ $modalMode === 'edit' ? 'Edit member' : 'New member' }}" size="large" :panel-class="$modalMode === 'create' ? 'member-editor-modal member-create-reference' : 'member-editor-modal'">
  <x-slot:header>
    <div class="modal-reference-heading"><span class="modal-heading-icon" aria-hidden="true"><x-icon name="user-plus" /></span><h2 class="uim-modal-title" id="memberModal-title">{{ $modalMode === 'edit' ? 'Edit member' : 'New member' }}</h2></div>
    <button type="button" class="uim-modal-close" data-close-modal aria-label="Close dialog"><x-icon name="x" /></button>
  </x-slot:header>
  <p class="muted modal-reference-intro">
    {{ $modalMode === 'edit' ? 'Changes apply immediately.' : 'Create a new account for the member portal. Passwords are stored hashed. If the response is lost, refresh Members before retrying; the account may already exist.' }}
  </p>
  <form id="memberModalForm" method="POST" enctype="multipart/form-data" data-member-editor
    action="{{ $modalMode === 'edit' ? route('admin.members.update', $modalMember) : route('admin.members.store') }}"
    @if($modalMode === 'edit') data-confirm-if-changed="member" @else data-confirm @endif
    data-confirm-review="{{ $modalMode === 'edit' ? 'member' : 'fields' }}" data-confirm-record="{{ $modalMember->name }}" data-confirm-email="{{ $modalMember->email }}"
    data-confirm-title="{{ $modalMode === 'edit' ? 'Save member changes?' : 'Create member account?' }}"
    data-confirm-message="{{ $modalMode === 'edit' ? 'Assignment removals apply only after this save succeeds.' : 'Create this member sign-in account with the selected committee assignments. Public directory entries do not grant administrative privileges.' }}"
    data-confirm-action="{{ $modalMode === 'edit' ? 'Save changes' : 'Create member' }}"
    data-confirm-variant="default">
    @csrf
    @if($modalMode === 'edit')
      @method('PUT')
      <input type="hidden" name="assignments_present" value="1" />
    @endif

    <div class="member-form-section">
      <div class="member-form-section-head"><span class="member-form-icon" aria-hidden="true"><x-icon name="members" /></span><div><h3>Member details</h3></div><p class="muted">Used for sign-in and account records.</p></div>
      <div class="grid2">
        <div class="field">
          <label for="mm-name">Name @if($modalMode === 'create')<span class="member-required" aria-hidden="true">*</span>@endif</label>
          <input id="mm-name" type="text" name="name" value="{{ old('name', $modalMember->name) }}" required maxlength="120" />
          @error('name')<p class="muted" role="alert" style="color:var(--danger)">{{ $message }}</p>@enderror
        </div>
        <div class="field">
          <label for="mm-email">Email @if($modalMode === 'create')<span class="member-required" aria-hidden="true">*</span>@endif</label>
          <input id="mm-email" type="email" name="email" value="{{ old('email', $modalMember->email) }}" required maxlength="255" />
          @error('email')<p class="muted" role="alert" style="color:var(--danger)">{{ $message }}</p>@enderror
        </div>
      </div>
    </div>

    @php
      $persistedRows = $modalMember->committeeAssignments->where('active', true)->map(fn ($assignment) => ['committee_key' => $assignment->committee_key, 'position' => $assignment->position])->values()->all();
      if ($modalMember->committeeAssignments->isEmpty() && $modalMember->committee_key) {
        $persistedRows = [['committee_key' => $modalMember->committee_key, 'position' => $modalMember->position ?: 'Member']];
      }
      $assignmentRetry = in_array(old('assignments_present'), ['1', 1], true);
      $assignmentRows = $assignmentRetry ? old('assignments', []) : old('assignments', $persistedRows);
      $assignmentRows = is_array($assignmentRows) ? array_values(array_filter($assignmentRows, 'is_array')) : [];
      $assignmentRows = array_map(fn ($row) => array_filter(array_intersect_key($row, array_flip(['committee_key', 'position', 'position_preset', 'position_other'])), 'is_string'), array_slice($assignmentRows, 0, 20));
      $assignmentTuple = function ($row) {
        $preset = $row['position_preset'] ?? '';
        $position = $preset === 'Other' ? ($row['position_other'] ?? '') : ($preset ?: ($row['position'] ?? ''));
        return ($row['committee_key'] ?? '').'|'.mb_strtolower(trim($position));
      };
      $persistedTuples = array_map($assignmentTuple, $persistedRows);
      $desiredTuples = array_map($assignmentTuple, $assignmentRows);
      if ($assignmentRetry) {
        foreach ($persistedRows as $row) {
          if (!in_array($assignmentTuple($row), $desiredTuples, true)) $assignmentRows[] = $row + ['_pending_removed' => true];
        }
      }
      if ($assignmentRows === [] && $modalMode === 'create') {
        $assignmentRows = [['committee_key' => '', 'position_preset' => 'Member']];
      }
    @endphp
    <div class="member-form-section">
      <div class="member-form-section-head"><span class="member-form-icon" aria-hidden="true"><x-icon name="layers" /></span><div><h3>Committee assignments</h3></div><p class="muted">Positions describe a member only. They never grant administrative privileges.</p></div>
      <div class="field">
        <label>Committee assignments</label>
        <p class="muted">One account may represent multiple committees. Inactive assignments are retained in account history.</p>
        <div id="memberAssignments" data-confirm-original="{{ json_encode($persistedRows) }}" data-assignment-template="{{ base64_encode(view('admin._assignment-row', ['index' => '__INDEX__', 'assignment' => ['committee_key' => '', 'position_preset' => 'Member'], 'committees' => $committees])->render()) }}">
          @foreach($assignmentRows as $index => $assignment)
            @include('admin._assignment-row', ['index' => $index, 'assignment' => $assignment, 'committees' => $committees, 'persisted' => $modalMode === 'edit' && in_array($assignmentTuple($assignment), $persistedTuples, true), 'removed' => $assignment['_pending_removed'] ?? false])
          @endforeach
        </div>
        @error('assignments')<p class="muted" role="alert" style="color:var(--danger)">{{ $message }}</p>@enderror
        <button type="button" class="btn btn-quiet btn-small" id="addMemberAssignment"><x-icon name="plus" />Add assignment</button>
      </div>
    </div>

    <div class="member-form-section">
      <div class="member-form-section-head"><span class="member-form-icon" aria-hidden="true"><x-icon name="file-image" /></span><div><h3>Profile photo</h3></div><p class="muted">JPG, PNG, or WebP up to 4 MB.</p></div>
      <div class="member-photo-editor">
        <x-image-picker
          picker-id="mm-photo"
          field="photo"
          :current="$modalMember->photo_path ?? ''"
          :current-alt="'Photo of '.$modalMember->name"
          label="Replace photo"
          hint="Choose an image, then save the member changes. Portrait photos (3:4) work best."
          browse-label="Choose image"
          aspect="portrait"
          :icon="$modalMode === 'create' ? 'file-image' : 'members'"
          inline />
        @if($modalMember->photo_path)
          <label class="member-photo-remove"><input type="checkbox" name="remove_photo" value="1" /> Remove current photo</label>
        @endif
      </div>
      @error('photo')<p class="muted" role="alert" style="color:var(--danger)">{{ $message }}</p>@enderror
    </div>

    <div class="member-form-section">
      <div class="member-form-section-head"><span class="member-form-icon" aria-hidden="true"><x-icon name="lock" /></span><div><h3>Password</h3></div><p class="muted">Passwords are stored hashed.</p></div>
      <div class="grid2">
        <div class="field">
          <label for="mm-password">Password{{ $modalMode === 'edit' ? ' (leave empty to keep)' : '' }} @if($modalMode === 'create')<span class="member-required" aria-hidden="true">*</span>@endif</label>
          <div class="modal-password-field"><input id="mm-password" type="password" name="password" {{ $modalMode === 'edit' ? '' : 'required' }} autocomplete="new-password" /><button type="button" data-password-toggle data-password-target="mm-password" data-password-label="new password" aria-controls="mm-password" aria-pressed="false" aria-label="Show new password">Show</button></div>
          @error('password')<p class="muted" role="alert" style="color:var(--danger)">{{ $message }}</p>@enderror
        </div>
        <div class="field">
          <label for="mm-password-confirmation">Confirm password @if($modalMode === 'create')<span class="member-required" aria-hidden="true">*</span>@endif</label>
          <div class="modal-password-field"><input id="mm-password-confirmation" type="password" name="password_confirmation" autocomplete="new-password" /><button type="button" data-password-toggle data-password-target="mm-password-confirmation" data-password-label="password confirmation" aria-controls="mm-password-confirmation" aria-pressed="false" aria-label="Show password confirmation">Show</button></div>
        </div>
      </div>
    </div>

    @if($modalMode === 'edit')
      <x-actor-password :required="false" />
      <p class="muted">Your password is required for assignment, sign-in email, credential changes or replacement/removal of a managed photo. Old-photo cleanup runs only after a successful save; do not repeat a committed save if cleanup needs attention.</p>
    @endif
    <div class="uim-modal-foot">
      <button type="button" class="btn btn-quiet" data-close-modal>Cancel</button>
      <button type="submit" class="btn btn-primary"><x-icon name="user-plus" />{{ $modalMode === 'edit' ? 'Save changes' : 'Create member' }}</button>
    </div>
  </form>

  @if($modalMode === 'edit')
    <div class="member-danger-section">
      <div><span class="section-kicker">Danger zone</span><h3>Delete account</h3><p class="muted">This permanently removes the member account and revokes its active session.</p></div>
      <form method="POST" action="{{ route('admin.members.destroy', $modalMember) }}"
        data-confirm
        data-confirm-review="fields" data-confirm-record="{{ $modalMember->name }}" data-confirm-risk="high"
        data-confirm-title="Delete member account permanently?"
        data-confirm-message="Permanently delete this member account and revoke its active session. Its personal folders and placements will be removed. This cannot be undone; committee document files are not deleted by this action."
        data-confirm-action="Delete account"
        data-confirm-variant="danger">
        @csrf
        @method('DELETE')
        <x-actor-password />
        <button class="btn btn-danger" type="submit"><x-icon name="trash" />Delete this account</button>
      </form>
    </div>
  @endif
</x-modal>
