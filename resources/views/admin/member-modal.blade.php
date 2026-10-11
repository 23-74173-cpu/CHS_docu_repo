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
    @php
      $assignmentRows = old('assignments', $modalMember->committeeAssignments->where('active', true)->map(fn ($assignment) => ['committee_key' => $assignment->committee_key, 'position' => $assignment->position])->values()->all());
      if ($assignmentRows === [] && $modalMember->committee_key) {
        $assignmentRows = [['committee_key' => $modalMember->committee_key, 'position' => $modalMember->position ?: 'Member']];
      }
      if ($assignmentRows === [] && $modalMode === 'create') {
        $assignmentRows = [['committee_key' => '', 'position' => 'Member']];
      }
    @endphp
    <div class="field">
      <label>Committee assignments</label>
      <p class="muted">One account may represent multiple committees and hold multiple positions. Inactive assignments are retained in the account history.</p>
      <div id="memberAssignments" data-assignment-template="{{ base64_encode(view('admin._assignment-row', ['index' => '__INDEX__', 'assignment' => ['committee_key' => '', 'position' => 'Member'], 'committees' => $committees])->render()) }}">
        @foreach($assignmentRows as $index => $assignment)
          @include('admin._assignment-row', ['index' => $index, 'assignment' => $assignment, 'committees' => $committees])
        @endforeach
      </div>
      @error('assignments')<p class="muted" role="alert" style="color:var(--danger)">{{ $message }}</p>@enderror
      <button type="button" class="btn btn-quiet btn-small" id="addMemberAssignment">Add assignment</button>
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
<script>
(() => {
  const list = document.getElementById('memberAssignments');
  const add = document.getElementById('addMemberAssignment');
  if (!list || !add) return;
  add.addEventListener('click', () => {
    const index = list.querySelectorAll('[data-assignment-row]').length;
    const template = atob(list.dataset.assignmentTemplate).replaceAll('__INDEX__', String(index));
    list.insertAdjacentHTML('beforeend', template);
  });
  document.getElementById('memberModalForm')?.addEventListener('submit', () => {
    list.querySelectorAll('[data-assignment-row]').forEach((row) => {
      if (!row.querySelector('select')?.value) row.remove();
    });
  });
  list.addEventListener('click', (event) => {
    if (event.target.closest('[data-remove-assignment]')) {
      const rows = list.querySelectorAll('[data-assignment-row]');
      if (rows.length > 1) event.target.closest('[data-assignment-row]').remove();
    }
  });
})();
</script>
