@extends('layouts.member')

@section('title', 'Member dashboard')

@section('content')
<x-page-header title="Dashboard" subtitle="Your committee workspace." />

<div class="section-card">
  <div style="display:flex;gap:1.25rem;align-items:center;flex-wrap:wrap">
    <x-avatar :user="$member" size="lg" />
    <div style="min-width:0">
      <h2 style="margin:0">{{ $member->name }}</h2>
      <p class="muted" style="margin:.25rem 0 0">
        {{ $member->position ?? 'Member' }}
        @if($committee)
          · <span class="badge">{{ $committee['abbr'] ?? '' }}</span> {{ $committee['name'] ?? $member->committee_key }}
        @endif
      </p>
      <p class="muted" style="margin:.25rem 0 0">{{ $member->email }}</p>
    </div>
    <div class="actions" style="margin:0 0 0 auto">
      <a class="btn btn-outline" href="{{ route('member.profile') }}"><x-icon name="profile" />Edit profile</a>
    </div>
  </div>
</div>

<div class="section-card">
  <h2>Your committee</h2>
  @if($committee)
    <p class="section-sub"><strong>{{ $committee['name'] ?? '' }}</strong></p>
    @if(!empty($committee['blurb']))
      <p class="muted" style="margin-bottom:1rem">{{ $committee['blurb'] }}</p>
    @endif
    @if(count($fellows) > 0)
      <table>
        <thead>
          <tr><th>Name</th><th>Position</th></tr>
        </thead>
        <tbody>
          @foreach($fellows as $f)
            <tr>
              <td>
                <span style="display:inline-flex;gap:.6rem;align-items:center">
                  <x-avatar name="{{ $f['name'] }}" size="sm" />
                  {{ $f['name'] }}
                </span>
              </td>
              <td class="muted">{{ $f['position'] }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    @else
      <div class="empty">No roster published for this committee yet.</div>
    @endif
  @else
    <div class="empty">You are not assigned to a committee yet. Your account is waiting for an administrator to assign you — document access unlocks after that.</div>
  @endif
</div>

<div class="section-card">
  <h2>Recent documents</h2>
  @if(!empty($recentDocuments))
    <table>
      <thead>
        <tr><th>Title</th><th>Size</th><th>Date</th></tr>
      </thead>
      <tbody>
        @foreach($recentDocuments as $doc)
          <tr>
            <td><strong>{{ $doc->title }}</strong></td>
            <td class="muted">{{ $doc->formatted_size }}</td>
            <td class="muted">{{ $doc->created_at->diffForHumans() }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  @else
    <div class="empty">No documents for your committee yet. Uploads from your committee appear here.</div>
  @endif
</div>

<div class="section-card">
  <h2>Shared with us</h2>
  @if(!empty($sharedCount))
    <p class="muted">{{ $sharedCount }} document(s) shared with your committee.</p>
    @if(Route::has('member.documents'))
      <div class="actions"><a class="btn btn-outline" href="{{ route('member.documents') }}">View shared documents</a></div>
    @endif
  @else
    <div class="empty">No documents shared with your committee yet.</div>
  @endif
</div>
@endsection
