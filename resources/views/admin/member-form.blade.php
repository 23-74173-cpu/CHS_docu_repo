@extends('layouts.admin')

@section('title', $member->exists ? 'Edit member' : 'New member')

@section('content')
<h1>{{ $member->exists ? 'Edit member' : 'New member' }}</h1>
<p class="muted">New accounts log in at the member portal. Passwords are stored hashed.</p>

<form method="POST" action="{{ $member->exists ? route('admin.members.update', $member) : route('admin.members.store') }}"
  data-confirm
  data-confirm-title="{{ $member->exists ? 'Save member changes?' : 'Create member account?' }}"
  data-confirm-message="{{ $member->exists ? 'The account is updated immediately.' : 'The new account can sign in at the member portal immediately.' }}"
  data-confirm-action="{{ $member->exists ? 'Save changes' : 'Create member' }}"
  data-confirm-variant="default">
  @csrf
  @if($member->exists)
    @method('PUT')
  @endif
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
    <div class="grid2">
      <div class="field">
        <label for="committee">Committee</label>
        <select id="committee" name="committee_key">
          <option value="">Unassigned</option>
          @foreach($committees as $id => $label)
            <option value="{{ $id }}" {{ old('committee_key', $member->committee_key) === $id ? 'selected' : '' }}>{{ $label }}</option>
          @endforeach
        </select>
      </div>
      <div class="field">
        <label for="position">Position</label>
        <input id="position" type="text" name="position" value="{{ old('position', $member->position) }}" maxlength="120" placeholder="Member" />
      </div>
    </div>
    <div class="grid2">
      <div class="field">
        <label for="password">Password{{ $member->exists ? ' (leave empty to keep)' : '' }}</label>
        <input id="password" type="password" name="password" {{ $member->exists ? '' : 'required' }} autocomplete="new-password" />
      </div>
      <div class="field">
        <label for="password_confirmation">Confirm password</label>
        <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" />
      </div>
    </div>
  </div>
  <div class="actions">
    <button class="btn btn-primary" type="submit">{{ $member->exists ? 'Save changes' : 'Create member' }}</button>
    <a class="btn btn-quiet" href="{{ route('admin.members') }}">Cancel</a>
  </div>
</form>

@if($member->exists)
  <form method="POST" action="{{ route('admin.members.destroy', $member) }}" style="margin-top:1.25rem"
    data-confirm
    data-confirm-title="Delete member?"
    data-confirm-message="This removes {{ $member->name }}'s account. This cannot be undone."
    data-confirm-action="Delete member"
    data-confirm-variant="danger">
    @csrf
    @method('DELETE')
    <button class="btn btn-danger" type="submit">Remove account</button>
  </form>
@endif
@endsection
