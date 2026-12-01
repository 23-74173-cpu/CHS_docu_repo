@extends(auth()->user()->isAdmin() ? 'layouts.admin' : 'layouts.member')

@section('title', 'Profile')

@section('content')
<div class="ui-stack member-profile-page" data-form-recovery-scope data-confirm-review="fields" data-confirm-record="{{ $member->name }}">
<x-page-header title="Profile" subtitle="Your account identity, committee assignments, and sign-in security." :crumbs="[['label' => 'Dashboard', 'url' => route($member->isAdmin() ? 'admin.dashboard' : 'member.dashboard')], ['label' => 'Profile']]" />

<section class="member-profile-hero" aria-label="Profile summary">
  <x-avatar :user="$member" size="lg" />
  <div class="member-profile-identity">
    <h2>{{ $member->name }}</h2>
    <div class="member-profile-role-chips" aria-label="Your roles and committees">
      <span class="member-profile-role-chip">{{ $member->isAdmin() ? 'Administrator' : 'Member' }}</span>
      @foreach($assignments as $assignment)
        <span class="member-profile-role-chip is-assignment">{{ $assignment->position }} · {{ \App\Services\CommitteeRegistry::abbr($assignment->committee_key) }}</span>
      @endforeach
    </div>
  </div>
</section>

@if($member->isMember())
<x-ui.card title="Personal information" subtitle="Your name and sign-in email are visible to your committee.">
  <form id="profile-info-form" method="POST" action="{{ route('member.profile.update') }}" data-track-dirty
    data-confirm-if-changed="email" data-confirm-review="email" data-confirm-email="{{ $member->email }}"
    data-confirm-title="Save personal information?"
    data-confirm-message="Your name and email are updated immediately."
    data-confirm-action="Save changes"
    data-confirm-variant="default">
    @csrf
    @method('PUT')
    <div class="grid2">
      <div class="field">
        <label for="name">Name</label>
        <input id="name" type="text" name="name" value="{{ old('name', $member->name) }}" required maxlength="120" />
      </div>
      <div class="field">
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email', $member->email) }}" required maxlength="255" />
      </div>
    </div>
    <x-actor-password :required="false" />
    <x-ui.toolbar label="Save personal information">
      <button class="btn btn-primary" type="submit">Save changes</button>
    </x-ui.toolbar>
  </form>
  @if($member->hasVerifiedEmail())
    <p class="muted" role="status">Your current email address is verified.</p>
  @else
    <div class="ui-stack" aria-live="polite">
      <p class="muted">Verify your current email address to receive workflow notifications.</p>
      <form method="POST" action="{{ route('member.email.verification-notification') }}">
        @csrf
        <button class="btn btn-secondary" type="submit">Send verification link</button>
      </form>
    </div>
  @endif
</x-ui.card>
<div class="profile-secondary-grid">
<x-ui.card title="Roles and committee assignments">
  <div class="member-profile-your-roles">
    @if($assignments->isNotEmpty())
      <ul>
        @foreach($assignments as $assignment)
          <li><strong>{{ $assignment->position }}</strong><span>{{ \App\Services\CommitteeRegistry::name($assignment->committee_key) }}</span></li>
        @endforeach
      </ul>
    @else
      <p class="muted">No committee assignments.</p>
    @endif
    <p class="muted">Your roles are managed by an administrator.</p>
  </div>
</x-ui.card>
<x-ui.card title="Profile photo">
  <section class="member-profile-photo" aria-labelledby="memberProfilePhotoHeading">
    <h3 id="memberProfilePhotoHeading" class="visually-hidden">Profile photo</h3>
    <p class="field-hint">Your initials appear if you have no photo. Choose a JPG, PNG, or WebP image up to 4 MB.</p>
    <div class="photo-editor photo-editor--single">
      <x-image-picker
        picker-id="profile-photo"
        :action="route('member.profile.photo.update')"
        field="photo"
        :current="$member->photo_path ?? ''"
        :current-alt="'Photo of '.$member->name"
        label="New photo"
        browse-label="Choose image"
        submit-label="Upload photo"
        aspect="portrait"
        icon="members"
        :actor-verification="true"
        :remove-action="$member->photo_path ? route('member.profile.photo.destroy') : null"
        remove-label="Remove photo"
        confirm-title="Update profile photo?"
        confirm-message="Your new photo appears across the member area immediately."
        confirm-action="Upload photo"
        remove-confirm-title="Remove profile photo?"
        remove-confirm-message="Your initials are shown instead."
        remove-confirm-action="Remove photo" />
    </div>
  </section>
</x-ui.card>
</div>

<x-ui.card title="Password & security" id="profile-security">
  @if($member->password === null)
    <x-ui.empty-state icon="lock" title="No password to change." description="Google-only accounts are managed through Google sign-in." />
  @else
    <p class="password-help">Enter your current password, then choose a new one.</p>
    <p class="field-hint">New passwords must be at least 12 characters and must not appear in known compromised-password lists.</p>
    <form id="profile-password-form" method="POST" action="{{ route('member.profile.password.update') }}" data-track-dirty
      data-confirm
      data-confirm-title="Change password?"
      data-confirm-message="You will sign in with the new password next time."
      data-confirm-action="Change password"
      data-confirm-variant="default">
      @csrf
      @method('PUT')
      <div class="field">
        <label for="current_password">Current password</label>
        <div class="password-input-control">
          <input id="current_password" type="password" name="current_password" required autocomplete="current-password" data-password-input data-actor-password />
          <button class="btn btn-quiet password-visibility-toggle" type="button" data-password-toggle data-password-target="current_password" data-password-label="current password" aria-label="Show current password" aria-controls="current_password" aria-pressed="false">Show</button>
        </div>
      </div>
      <div class="grid2">
        <div class="field">
          <label for="password">New password</label>
          <div class="password-input-control">
            <input id="password" type="password" name="password" required autocomplete="new-password" data-password-input />
            <button class="btn btn-quiet password-visibility-toggle" type="button" data-password-toggle data-password-target="password" data-password-label="new password" aria-label="Show new password" aria-controls="password" aria-pressed="false">Show</button>
          </div>
        </div>
        <div class="field">
          <label for="password_confirmation">Confirm new password</label>
          <div class="password-input-control">
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" data-password-input />
            <button class="btn btn-quiet password-visibility-toggle" type="button" data-password-toggle data-password-target="password_confirmation" data-password-label="password confirmation" aria-label="Show password confirmation" aria-controls="password_confirmation" aria-pressed="false">Show</button>
          </div>
        </div>
      </div>
      <x-ui.toolbar label="Change password">
        <button class="btn btn-primary" type="submit">Change password</button>
      </x-ui.toolbar>
    </form>
  @endif
</x-ui.card>

@push('quick-actions')
  @can('update', $member)
    <button type="button" class="qa-item" data-qa-click="#profile-info-form button[type='submit']"><x-icon name="check" /><span>Save profile</span></button>
    @if($member->password !== null)
      <button type="button" class="qa-item" data-qa-scroll="#profile-security"><x-icon name="lock" /><span>Change password</span></button>
    @endif
  @endcan
@endpush
@else
<x-ui.card title="Read-only account information" subtitle="Administrator account editing is not enabled by this interface.">
  <dl class="document-detail-grid">
    <div><dt>Name</dt><dd>{{ $member->name }}</dd></div>
    <div><dt>Email</dt><dd>{{ $member->email }}</dd></div>
    <div><dt>Role</dt><dd>{{ $member->admin_position ?: ($member->admin_role ?: 'Administrator') }}</dd></div>
  </dl>
  <p class="muted">Role assignments and administrator account changes remain managed through their existing authorized workflows.</p>
</x-ui.card>
@endif
</div>
@endsection
