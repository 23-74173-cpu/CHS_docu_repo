@extends('layouts.member')

@section('title', 'Member dashboard')

@section('content')
<h1 style="margin-top:1.5rem">Hello, {{ $member->name }}</h1>
<p class="muted">{{ $member->position ?? 'Member' }}{{ $committee ? ' · '.($committee['name'] ?? $member->committee_key) : '' }}</p>

<div class="card">
  <h2 style="margin-top:0">Your committee</h2>
  @if($committee)
    <p><strong>{{ $committee['abbr'] ?? '' }}</strong></p>
    <p>{{ $committee['name'] ?? '' }}</p>
    @if(!empty($committee['blurb']))
      <p class="muted">{{ $committee['blurb'] }}</p>
    @endif
  @else
    <p class="muted">You are not assigned to a committee yet. Contact the council office.</p>
  @endif
</div>

@if($committee && count($fellows) > 0)
  <div class="card">
    <h2 style="margin-top:0">Roster</h2>
    <table>
      <thead>
        <tr><th>Name</th><th>Position</th></tr>
      </thead>
      <tbody>
        @foreach($fellows as $f)
          <tr>
            <td>{{ $f['name'] }}</td>
            <td class="muted">{{ $f['position'] }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@endif

<div class="card">
  <h2 style="margin-top:0">Account</h2>
  <p class="muted">{{ $member->email }}</p>
  <div class="actions">
    <a class="btn btn-outline" href="{{ route('member.profile') }}">Edit profile</a>
    <a class="btn btn-quiet" href="/">View public site</a>
  </div>
</div>
@endsection
