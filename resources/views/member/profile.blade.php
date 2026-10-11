@extends('layouts.member')

@section('title', 'Profile')

@section('content')
<x-page-header title="Profile" subtitle="{{ $committeeName ?? 'No committee assigned yet' }}" />

<div class="section-card">
  <h2>Profile photo</h2>
  <p class="section-sub">Shown beside your name in rosters and document lists. JPG, PNG, or WebP up to 4 MB.</p>
  <div class="photo-editor">
    <x-avatar :user="$member" size="lg" />
    <x-image-picker
      picker-id="profile-photo"
      :action="route('member.profile.photo.update')"
      field="photo"
      :current="$member->photo_path ?? ''"
      :current-alt="'Photo of '.$member->name"
      label="New photo"
      hint="Square photos work best. Your new photo appears across the member area immediately."
      browse-label="Choose image"
      submit-label="Upload photo"
      aspect="portrait"
      icon="members"
      :remove-action="$member->photo_path ? route('member.profile.photo.destroy') : null"
      remove-label="Remove photo"
      confirm-title="Update profile photo?"
      confirm-message="Your new photo appears across the member area immediately."
      confirm-action="Upload photo"
      remove-confirm-title="Remove profile photo?"
      remove-confirm-message="Your initials are shown instead."
      remove-confirm-action="Remove photo" />
  </div>
</div>

<div class="section-card">
  <h2>Personal information</h2>
  <p class="section-sub">Your name and sign-in email. Your committee assignments and positions are managed by an administrator.</p>
  @if($assignments->isNotEmpty())
    <div class="chips" aria-label="Active committee assignments" style="margin-bottom:1rem">
      @foreach($assignments as $assignment)<span class="chip">{{ strtoupper($assignment->committee_key) }} · {{ $assignment->position }}</span>@endforeach
    </div>
  @endif
  <form method="POST" action="{{ route('member.profile.update') }}"
    data-confirm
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
    <div class="actions">
      <button class="btn btn-primary" type="submit">Save changes</button>
    </div>
  </form>
</div>

<div class="section-card">
  <h2>Password</h2>
  @if($member->password === null)
    <p class="section-sub">This account signs in with Google and has no password. Use “Continue with Google” on the login page.</p>
    <div class="empty">No password to change. Google-only accounts are managed through Google sign-in.</div>
  @else
    <p class="section-sub">Leave nothing blank: all three fields are required to change your password.</p>
    <form method="POST" action="{{ route('member.profile.password.update') }}"
      data-confirm
      data-confirm-title="Change password?"
      data-confirm-message="You will sign in with the new password next time."
      data-confirm-action="Change password"
      data-confirm-variant="default">
      @csrf
      @method('PUT')
      <div class="field">
        <label for="current_password">Current password</label>
        <input id="current_password" type="password" name="current_password" required autocomplete="current-password" />
      </div>
      <div class="grid2">
        <div class="field">
          <label for="password">New password</label>
          <input id="password" type="password" name="password" required autocomplete="new-password" />
        </div>
        <div class="field">
          <label for="password_confirmation">Confirm new password</label>
          <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" />
        </div>
      </div>
      <div class="actions">
        <button class="btn btn-primary" type="submit">Change password</button>
      </div>
    </form>
  @endif
</div>
@endsection
