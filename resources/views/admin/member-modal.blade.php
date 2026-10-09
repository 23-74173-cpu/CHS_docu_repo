{{--
  Member create/edit form rendered inside <x-modal id="memberModal"> on the
  members index. Variables: $modalMember (User), $committees ([id => label]),
  $modalMode ('create'|'edit').
--}}
<x-modal id="memberModal" title="{{ $modalMode === 'edit' ? 'Edit member' : 'New member' }}" wide="true">
  <p class="muted" style="margin-bottom:1rem">
    {{ $modalMode === 'edit' ? 'Changes apply immediately.' : 'New accounts sign in at the member portal. Passwords are stored hashed.' }}
  </p>
  <form id="memberModalForm" method="POST" enctype="multipart/form-data"
    action="{{ $modalMode === 'edit' ? route('admin.members.update', $modalMember) : route('admin.members.store') }}"
    data-confirm
    data-confirm-title="{{ $modalMode === 'edit' ? 'Save member changes?' : 'Create member account?' }}"
    data-confirm-message="{{ $modalMode === 'edit' ? 'The account is updated immediately.' : 'The new account can sign in at the member portal immediately.' }}"
    data-confirm-action="{{ $modalMode === 'edit' ? 'Save changes' : 'Create member' }}"
    data-confirm-variant="default">
    @csrf
    @if($modalMode === 'edit')
      @method('PUT')
    @endif
    <div class="grid2">
      <div class="field">
        <label for="mm-name">Name</label>
        <input id="mm-name" type="text" name="name" value="{{ old('name', $modalMember->name) }}" required maxlength="120" />
        @error('name')<p class="muted" role="alert" style="color:var(--danger)">{{ $message }}</p>@enderror
      </div>
      <div class="field">
        <label for="mm-email">Email</label>
        <input id="mm-email" type="email" name="email" value="{{ old('email', $modalMember->email) }}" required maxlength="255" />
        @error('email')<p class="muted" role="alert" style="color:var(--danger)">{{ $message }}</p>@enderror
      </div>
    </div>
    <div class="grid2">
      <div class="field">
        <label for="mm-committee">Committee</label>
        <select id="mm-committee" name="committee_key">
          <option value="">Unassigned</option>
          @foreach($committees as $id => $label)
            <option value="{{ $id }}" {{ old('committee_key', $modalMember->committee_key) === $id ? 'selected' : '' }}>{{ $label }}</option>
          @endforeach
        </select>
        @error('committee_key')<p class="muted" role="alert" style="color:var(--danger)">{{ $message }}</p>@enderror
      </div>
      <div class="field">
        <label for="mm-position">Position</label>
        <input id="mm-position" type="text" name="position" value="{{ old('position', $modalMember->position) }}" maxlength="120" placeholder="Member" />
        @error('position')<p class="muted" role="alert" style="color:var(--danger)">{{ $message }}</p>@enderror
      </div>
    </div>
    <div class="field">
      <label for="mm-photo">Profile photo (JPG, PNG, or WebP, up to 4 MB)</label>
      @if($modalMember->photo_path)
        <div style="display:flex;gap:.75rem;align-items:center;margin-bottom:.5rem">
          <x-avatar :user="$modalMember" size="md" />
          <label style="font-weight:400;display:inline-flex;gap:.4rem;align-items:center">
            <input type="checkbox" name="remove_photo" value="1" /> Remove current photo
          </label>
        </div>
      @endif
      <input id="mm-photo" type="file" name="photo" accept=".jpg,.jpeg,.png,.webp" />
      @error('photo')<p class="muted" role="alert" style="color:var(--danger)">{{ $message }}</p>@enderror
    </div>
    <div class="grid2">
      <div class="field">
        <label for="mm-password">Password{{ $modalMode === 'edit' ? ' (leave empty to keep)' : '' }}</label>
        <input id="mm-password" type="password" name="password" {{ $modalMode === 'edit' ? '' : 'required' }} autocomplete="new-password" />
        @error('password')<p class="muted" role="alert" style="color:var(--danger)">{{ $message }}</p>@enderror
      </div>
      <div class="field">
        <label for="mm-password-confirmation">Confirm password</label>
        <input id="mm-password-confirmation" type="password" name="password_confirmation" autocomplete="new-password" />
      </div>
    </div>
    <div class="uim-modal-foot">
      <button type="button" class="btn btn-quiet" data-close-modal>Cancel</button>
      <button type="submit" class="btn btn-primary">{{ $modalMode === 'edit' ? 'Save changes' : 'Create member' }}</button>
    </div>
  </form>

  @if($modalMode === 'edit')
    <form method="POST" action="{{ route('admin.members.destroy', $modalMember) }}" style="margin-top:1.25rem;border-top:1px solid var(--line);padding-top:1rem"
      data-confirm
      data-confirm-title="Delete member?"
      data-confirm-message="This removes {{ $modalMember->name }}'s account. This cannot be undone."
      data-confirm-action="Delete member"
      data-confirm-variant="danger">
      @csrf
      @method('DELETE')
      <button class="btn btn-danger" type="submit"><x-icon name="trash" />Delete this account</button>
    </form>
  @endif
</x-modal>
