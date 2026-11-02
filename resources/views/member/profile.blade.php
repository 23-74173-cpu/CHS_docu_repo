@extends('layouts.member')

@section('title', 'Profile')

@section('content')
<div class="ui-stack">
<x-page-header plain title="Profile" subtitle="{{ $committeeName ?? 'No committee assigned yet' }}" />

@php
  $profileTab = 'profile';
  if ($errors->hasAny(['photo', 'image'])) $profileTab = 'photo';
  elseif ($errors->hasAny(['current_password', 'password', 'password_confirmation'])) $profileTab = 'security';
@endphp
<x-ui.connected label="Profile sections">
  <x-ui.tabs label="Profile sections" role="tablist" data-editor-tabs data-warn-dirty aria-controls="profile-panels">
    <x-ui.tab :active="$profileTab === 'profile'" id="profile-tab-profile" role="tab" data-editor-tab="profile" aria-controls="profile-panel-profile">Profile<span class="dirty-dot" aria-hidden="true"> ●</span></x-ui.tab>
    <x-ui.tab :active="$profileTab === 'photo'" id="profile-tab-photo" role="tab" data-editor-tab="photo" aria-controls="profile-panel-photo">Photo<span class="dirty-dot" aria-hidden="true"> ●</span></x-ui.tab>
    <x-ui.tab :active="$profileTab === 'security'" id="profile-tab-security" role="tab" data-editor-tab="security" aria-controls="profile-panel-security">Password &amp; security<span class="dirty-dot" aria-hidden="true"> ●</span></x-ui.tab>
  </x-ui.tabs>

  <x-ui.tab-panels id="profile-panels">
  <x-ui.tab-panel id="profile-panel-profile" data-editor-panel="profile" aria-labelledby="profile-tab-profile" :hidden="$profileTab !== 'profile'">
    <x-ui.card>
      <div class="editor-tab-heading">
        <h2>Personal information</h2>
        <x-ui.info-popover label="About personal information">
          <p>Your name and sign-in email update immediately. Committee assignments and positions are managed by an administrator.</p>
        </x-ui.info-popover>
      </div>
      @if($assignments->isNotEmpty())
        <div class="chips" aria-label="Active committee assignments" style="margin-bottom:1rem">
          @foreach($assignments as $assignment)<span class="chip">{{ strtoupper($assignment->committee_key) }} · {{ $assignment->position }}</span>@endforeach
        </div>
      @else
        <x-ui.empty-state icon="members" size="sm" title="No committee assignments." />
      @endif
      <form id="profile-info-form" method="POST" action="{{ route('member.profile.update') }}" data-track-dirty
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
        <x-ui.toolbar label="Save personal information">
          <button class="btn btn-primary" type="submit">Save changes</button>
        </x-ui.toolbar>
      </form>
    </x-ui.card>
  </x-ui.tab-panel>

  <x-ui.tab-panel id="profile-panel-photo" data-editor-panel="photo" aria-labelledby="profile-tab-photo" :hidden="$profileTab !== 'photo'">
    <x-ui.card>
      <div class="editor-tab-heading">
        <h2>Profile photo</h2>
        <x-ui.info-popover label="About your profile photo">
          <p>Your photo appears beside your name in rosters and document lists. JPG, PNG, or WebP up to 4 MB; portrait crops (3:4) work best. Updates take effect immediately.</p>
        </x-ui.info-popover>
      </div>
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
          :remove-action="$member->photo_path ? route('member.profile.photo.destroy') : null"
          remove-label="Remove photo"
          confirm-title="Update profile photo?"
          confirm-message="Your new photo appears across the member area immediately."
          confirm-action="Upload photo"
          remove-confirm-title="Remove profile photo?"
          remove-confirm-message="Your initials are shown instead."
          remove-confirm-action="Remove photo" />
      </div>
    </x-ui.card>
  </x-ui.tab-panel>

  <x-ui.tab-panel id="profile-panel-security" data-editor-panel="security" aria-labelledby="profile-tab-security" :hidden="$profileTab !== 'security'">
    <x-ui.card>
      <div class="editor-tab-heading">
        <h2>Password</h2>
        <x-ui.info-popover :label="$member->password === null ? 'About Google sign-in' : 'About password changes'">
          @if($member->password === null)
            <p>This account uses Google sign-in and does not have a local password.</p>
          @else
            <p>Enter your current password, then choose a new one. All three fields are required; the existing password policy still applies.</p>
          @endif
        </x-ui.info-popover>
      </div>
      @if($member->password === null)
        <x-ui.empty-state icon="lock" title="No password to change." description="Google-only accounts are managed through Google sign-in." />
      @else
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
          <x-ui.toolbar label="Change password">
            <button class="btn btn-primary" type="submit">Change password</button>
          </x-ui.toolbar>
        </form>
      @endif
    </x-ui.card>
  </x-ui.tab-panel>
  </x-ui.tab-panels>
</x-ui.connected>
@push('quick-actions')
  @can('update', $member)
    <button type="button" class="qa-item" data-qa-click="#profile-info-form button[type='submit']"><x-icon name="check" /><span>Save profile</span></button>
    <button type="button" class="qa-item" data-qa-click="[data-editor-tab='security']"><x-icon name="lock" /><span>Change password</span></button>
  @endcan
@endpush
</div>
@endsection
