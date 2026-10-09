@extends('layouts.member')

@section('title', 'Profile')

@section('content')
<h1 style="margin-top:1.5rem">Profile</h1>
<p class="muted">{{ $committeeName ?? 'No committee assigned' }}</p>

<form method="POST" action="{{ route('member.profile.update') }}" enctype="multipart/form-data"
  data-confirm
  data-confirm-title="Save profile changes?"
  data-confirm-message="Your name, email, photo, or password is updated immediately."
  data-confirm-action="Save changes"
  data-confirm-variant="default">
  @csrf
  @method('PUT')
  <div class="card">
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
    <div class="field">
      <label for="photo">Photo (JPG, PNG, or WebP, up to 4 MB)</label>
      @if($member->photo_path)
        <img class="thumb" src="{{ $member->photo_path }}" alt="Current profile photo" style="margin-bottom:.5rem" />
      @endif
      <input id="photo" type="file" name="photo" accept=".jpg,.jpeg,.png,.webp" />
    </div>
  </div>
  <div class="card">
    <h2 style="margin-top:0">Change password</h2>
    <p class="muted">Leave empty to keep the current password.</p>
    <div class="field">
      <label for="current_password">Current password</label>
      <input id="current_password" type="password" name="current_password" autocomplete="current-password" />
    </div>
    <div class="grid2">
      <div class="field">
        <label for="password">New password</label>
        <input id="password" type="password" name="password" autocomplete="new-password" />
      </div>
      <div class="field">
        <label for="password_confirmation">Confirm new password</label>
        <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" />
      </div>
    </div>
  </div>
  <div class="actions">
    <button class="btn btn-primary" type="submit">Save profile</button>
    <a class="btn btn-quiet" href="{{ route('member.dashboard') }}">Cancel</a>
  </div>
</form>
@endsection
