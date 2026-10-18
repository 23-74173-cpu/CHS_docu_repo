{{-- Member create/edit form rendered inside the member index modal. --}}
<x-modal id="memberModal" title="{{ $modalMode === 'edit' ? 'Edit member' : 'New member' }}" size="large" panel-class="member-editor-modal">
  <p class="muted" style="margin-bottom:1rem">
    {{ $modalMode === 'edit' ? 'Changes apply immediately.' : 'New accounts sign in at the member portal. Passwords are stored hashed.' }}
  </p>
  <form id="memberModalForm" method="POST" enctype="multipart/form-data"
    action="{{ $modalMode === 'edit' ? route('admin.members.update', $modalMember) : route('admin.members.store') }}"
    data-confirm
    data-confirm-title="{{ $modalMode === 'edit' ? 'Save member changes?' : 'Create member account?' }}"
    data-confirm-message="{{ $modalMode === 'edit' ? 'The account is updated immediately.' : 'The new account can sign in to the member portal immediately.' }}"
    data-confirm-action="{{ $modalMode === 'edit' ? 'Save changes' : 'Create member' }}"
    data-confirm-variant="default">
    @csrf
    @if($modalMode === 'edit')
      @method('PUT')
    @endif

    <div class="member-form-section">
      <div class="member-form-section-head"><div><span class="section-kicker">Identity</span><h3>Member details</h3></div><p class="muted">Used for sign-in and account records.</p></div>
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
    </div>

    @php
      $assignmentRows = old('assignments', $modalMember->committeeAssignments->where('active', true)->map(fn ($assignment) => ['committee_key' => $assignment->committee_key, 'position' => $assignment->position])->values()->all());
      if ($assignmentRows === [] && $modalMember->committee_key) {
        $assignmentRows = [['committee_key' => $modalMember->committee_key, 'position' => $modalMember->position ?: 'Member']];
      }
      if ($assignmentRows === [] && $modalMode === 'create') {
        $assignmentRows = [['committee_key' => '', 'position_preset' => 'Member']];
      }
    @endphp
    <div class="member-form-section">
      <div class="member-form-section-head"><div><span class="section-kicker">Access scope</span><h3>Committee assignments</h3></div><p class="muted">Positions describe a member only. They never grant administrative privileges.</p></div>
      <div class="field">
        <label>Committee assignments</label>
        <p class="muted">One account may represent multiple committees. Inactive assignments are retained in account history.</p>
        <div id="memberAssignments" data-assignment-template="{{ base64_encode(view('admin._assignment-row', ['index' => '__INDEX__', 'assignment' => ['committee_key' => '', 'position_preset' => 'Member'], 'committees' => $committees])->render()) }}">
          @foreach($assignmentRows as $index => $assignment)
            @include('admin._assignment-row', ['index' => $index, 'assignment' => $assignment, 'committees' => $committees])
          @endforeach
        </div>
        @error('assignments')<p class="muted" role="alert" style="color:var(--danger)">{{ $message }}</p>@enderror
        <button type="button" class="btn btn-quiet btn-small" id="addMemberAssignment">Add assignment</button>
      </div>
    </div>

    <div class="member-form-section">
      <div class="member-form-section-head"><div><span class="section-kicker">Profile</span><h3>Profile photo</h3></div><p class="muted">JPG, PNG, or WebP up to 4 MB.</p></div>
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
          icon="members"
          inline />
        @if($modalMember->photo_path)
          <label class="member-photo-remove"><input type="checkbox" name="remove_photo" value="1" /> Remove current photo</label>
        @endif
      </div>
      @error('photo')<p class="muted" role="alert" style="color:var(--danger)">{{ $message }}</p>@enderror
    </div>

    <div class="member-form-section">
      <div class="member-form-section-head"><div><span class="section-kicker">Security</span><h3>Password</h3></div><p class="muted">Passwords are stored hashed.</p></div>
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
    </div>

    <div class="uim-modal-foot">
      <button type="button" class="btn btn-quiet" data-close-modal>Cancel</button>
      <button type="submit" class="btn btn-primary">{{ $modalMode === 'edit' ? 'Save changes' : 'Create member' }}</button>
    </div>
  </form>

  @if($modalMode === 'edit')
    <div class="member-danger-section">
      <div><span class="section-kicker">Danger zone</span><h3>Delete account</h3><p class="muted">This permanently removes the member account and revokes its active session.</p></div>
      <form method="POST" action="{{ route('admin.members.destroy', $modalMember) }}"
        data-confirm
        data-confirm-title="Delete member?"
        data-confirm-message="This removes {{ $modalMember->name }}'s account. This cannot be undone."
        data-confirm-action="Delete member"
        data-confirm-variant="danger">
        @csrf
        @method('DELETE')
        <button class="btn btn-danger" type="submit"><x-icon name="trash" />Delete this account</button>
      </form>
    </div>
  @endif
</x-modal>
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
(() => {
  const list = document.getElementById('memberAssignments');
  const add = document.getElementById('addMemberAssignment');
  if (!list || !add) return;
  const syncPosition = (row) => {
    const select = row.querySelector('[data-position-preset]');
    const other = row.querySelector('[data-position-other]');
    const input = other?.querySelector('input');
    if (!select || !other) return;
    const isOther = select.value === 'Other';
    other.hidden = !isOther;
    if (input) input.disabled = !isOther;
  };
  // Committee labels are longer than the select box: mirror the selected
  // option text into a tooltip so the full committee name stays readable.
  const syncCommitteeTitle = (row) => {
    const select = row.querySelector('select[id*="-committee"]');
    const option = select?.selectedOptions[0];
    if (select && option) select.title = option.textContent.trim();
  };
  const syncRow = (row) => { syncPosition(row); syncCommitteeTitle(row); };
  list.querySelectorAll('[data-assignment-row]').forEach(syncRow);
  add.addEventListener('click', () => {
    const index = list.querySelectorAll('[data-assignment-row]').length;
    const template = atob(list.dataset.assignmentTemplate).replaceAll('__INDEX__', String(index));
    list.insertAdjacentHTML('beforeend', template);
    syncRow(list.querySelector('[data-assignment-row]:last-child'));
  });
  document.getElementById('memberModalForm')?.addEventListener('submit', () => {
    list.querySelectorAll('[data-assignment-row]').forEach((row) => {
      if (!row.querySelector('select')?.value) row.remove();
    });
  });
  list.addEventListener('change', (event) => {
    const row = event.target.closest('[data-assignment-row]');
    if (!row) return;
    if (event.target.closest('[data-position-preset]')) syncPosition(row);
    syncCommitteeTitle(row);
  });
  list.addEventListener('click', (event) => {
    if (event.target.closest('[data-remove-assignment]')) {
      const rows = list.querySelectorAll('[data-assignment-row]');
      if (rows.length > 1) event.target.closest('[data-assignment-row]').remove();
    }
  });
})();
</script>
