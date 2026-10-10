@extends('layouts.member')

@section('title', 'Member dashboard')

@section('content')
<div class="card page-head-card">
<span class="section-kicker">Member workspace</span>
<h1 class="dash-greet">{{ $greeting }}, {{ $firstName }}</h1>
<p class="muted dash-sub">A clear view of your committee's documents, requests, and people.</p>
</div>

@if(!$assigned)
  <div class="portal-alert-stack">
    <div class="notice-banner" role="status">
      <x-icon name="info" />
      <div>
        <strong>Waiting for committee assignment</strong>
        <p>Your account is still waiting for an administrator to assign you to a committee. Documents unlock after that. Questions? Contact <a href="mailto:{{ $councilEmail }}">{{ $councilEmail }}</a>.</p>
      </div>
    </div>
  </div>
@endif

<div class="section-card">
  <div class="profile-hero">
    <x-avatar :user="$member" size="lg" />
    <div style="min-width:0">
      <h2 style="margin:0">{{ $member->name }}</h2>
      <p class="muted" style="margin:.25rem 0 0">{{ $member->email }}</p>
      <p style="margin:.5rem 0 0;display:flex;gap:.5rem;flex-wrap:wrap">
        <span class="badge badge-muted">{{ $member->position ?? 'Member' }}</span>
        @if($committee)
          <span class="badge">{{ $committee['abbr'] ?? '' }} · {{ $committee['name'] ?? $member->committee_key }}</span>
        @else
          <span class="badge badge-muted">Unassigned</span>
        @endif
      </p>
      @if($member->google_id)
        <p class="muted" style="margin:.5rem 0 0;font-size:.8rem">Signed in with Google</p>
      @endif
    </div>
     <div class="actions">
      <a class="btn btn-outline" href="{{ route('member.profile') }}"><x-icon name="profile" />Edit profile</a>
    </div>
  </div>
</div>

@if($assigned)
  <div class="stat-grid" aria-label="Committee at a glance">
    <a class="stat-tile" href="{{ route('member.documents', ['tab' => 'owned']) }}"><strong>{{ $ownedCount }}</strong><span>Committee documents</span></a>
    <a class="stat-tile" href="{{ route('member.documents', ['tab' => 'shared']) }}"><strong>{{ $sharedCount }}</strong><span>Shared with us</span></a>
    <a class="stat-tile" href="{{ route('member.documents', ['tab' => 'owned']) }}"><strong>{{ $myUploads }}</strong><span>My uploads</span></a>
  </div>

   <div class="quick-actions" aria-label="Quick actions">
    <button type="button" class="btn btn-primary" data-open-modal="uploadModal"><x-icon name="upload" />Upload document</button>
    <a class="btn btn-outline" href="{{ route('member.documents') }}"><x-icon name="documents" />View documents</a>
    <a class="btn btn-quiet" href="{{ route('member.profile') }}"><x-icon name="profile" />Edit profile</a>
  </div>

  <div class="section-card">
    <div class="card-header">
      <div><span class="section-kicker">Recent</span><h2 style="margin:0">Recent documents</h2></div>
      <a class="muted" href="{{ route('member.documents', ['tab' => 'owned']) }}">View all</a>
    </div>
  <x-ui.lazy-section label="Recent documents" minHeight="8rem">
    @if($recentDocuments->count())
      <ul class="doc-list">
        @foreach($recentDocuments as $doc)
          <li>
            <strong>{{ $doc->title }}</strong>
            <span class="muted">{{ $doc->formatted_size }} · {{ $doc->created_at->diffForHumans() }}</span>
          </li>
        @endforeach
      </ul>
    @else
      <div class="empty" style="margin-top:.75rem">
        <p>No documents yet — upload the first one for your committee.</p>
        <p style="margin-top:.75rem"><button type="button" class="btn btn-outline" data-open-modal="uploadModal"><x-icon name="upload" />Upload document</button></p>
      </div>
    @endif
  </x-ui.lazy-section>
  </div>

   <div class="section-card">
     <div class="card-header">
      <h2 style="margin:0">Shared with us</h2>
      <a class="muted" href="{{ route('member.documents', ['tab' => 'shared']) }}">View all</a>
    </div>
  <x-ui.lazy-section label="Documents shared with us" minHeight="8rem">
    @if($sharedDocuments->count())
      <ul class="doc-list">
        @foreach($sharedDocuments as $doc)
          <li>
            <strong>{{ $doc->title }}</strong>
            <span class="muted">from {{ $doc->committee_key }} · {{ $doc->created_at->diffForHumans() }}</span>
          </li>
        @endforeach
      </ul>
    @else
      <div class="empty" style="margin-top:.75rem">No documents shared with your committee yet.</div>
    @endif
  </x-ui.lazy-section>
  </div>

   <div class="section-card">
     <div class="card-header">
      <h2 style="margin:0">Committee roster</h2>
      @if($committee)
        <a class="muted" href="{{ url('/#committee-'.$committee['id']) }}">View full roster</a>
      @endif
    </div>
  <x-ui.lazy-section label="Committee roster" minHeight="8rem">
    @if($committee && count($fellows) > 0)
      <p class="muted" style="font-size:.85rem">{{ $committee['name'] ?? '' }}</p>
      <ul class="roster-list">
        @foreach($fellows as $f)
          <li>
            <x-avatar name="{{ $f['name'] }}" size="sm" />
            <span class="who"><strong>{{ $f['name'] }}</strong><span>{{ $f['position'] }}</span></span>
          </li>
        @endforeach
      </ul>
    @else
      <div class="empty" style="margin-top:.75rem">No roster published for this committee yet.</div>
    @endif
  </x-ui.lazy-section>
  </div>

  @include('documents._upload-modal', [
    'uploadAction' => route('member.documents.store'),
    'showCommitteeSelect' => false,
    'committees' => [],
    'accept' => '.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.csv,.txt,.png,.jpg,.jpeg,.webp,.zip',
    'acceptHint' => 'PDF, Office, images, text, or ZIP',
    'maxKb' => config('documents.max_kb'),
    'maxMb' => (int) round(config('documents.max_kb') / 1024),
  ])
@else
  <div class="quick-actions" aria-label="Quick actions">
    <button type="button" class="btn btn-primary" disabled aria-disabled="true" title="Available after committee assignment">Upload document</button>
    <a class="btn btn-quiet" href="{{ route('member.profile') }}"><x-icon name="profile" />Edit profile</a>
  </div>
@endif
@endsection
