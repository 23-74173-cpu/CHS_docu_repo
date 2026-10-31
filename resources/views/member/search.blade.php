@extends('layouts.member')

@section('title', 'Search')

@section('content')
<div class="ui-stack">
  <x-page-header title="Search" subtitle="Authorized documents, folders, and requests in {{ $activeCommitteeName }}." />

  <x-ui.filter-card label="Search filters" label-id="memberSearchFilters" data-topbar-control>
    <form method="GET" action="{{ route('member.search') }}" class="filter-grid" role="search" aria-labelledby="memberSearchFilters">
      <div class="field">
        <label for="member-search-q">Search term</label>
        <input id="member-search-q" type="search" name="q" value="{{ $query }}" minlength="2" maxlength="120" placeholder="Title, reference, requester, or filename" autofocus />
        <p class="field-hint">At least two characters. Results are limited to your active committee and active shares.</p>
      </div>
      <div class="field">
        <label for="member-search-type">Show</label>
        <select id="member-search-type" name="type">
          <option value="all" @selected($type === 'all')>Everything</option>
          <option value="documents" @selected($type === 'documents')>Documents</option>
          <option value="folders" @selected($type === 'folders')>Folders</option>
          <option value="requests" @selected($type === 'requests')>Requests</option>
        </select>
      </div>
      <div class="filter-actions">
        <a class="btn btn-quiet" href="{{ route('member.search') }}">Reset</a>
        <button class="btn btn-primary" type="submit"><x-icon name="search" />Search</button>
      </div>
    </form>
  </x-ui.filter-card>

  @if($results['too_short'])
    <x-ui.empty-state icon="search" title="Enter at least two characters." description="Search looks at titles, filenames, folder names, request subjects, and references you are authorized to see." />
  @elseif($results['total'] === 0)
    <x-ui.empty-state icon="search" title="No authorized results for “{{ $query }}”." description="Try another term or switch the active committee. Search never reveals records from committees or shares you cannot access." />
  @else
    <p class="list-count" role="status">{{ $results['total'] }} {{ \Illuminate\Support\Str::plural('result', $results['total']) }} in {{ $activeCommitteeName }}</p>

    @foreach($results['groups'] as $group)
      @if($group['count'] > 0)
        <x-ui.card :title="$group['label']" :subtitle="$group['description']">
          <x-slot:actions>
            <span class="muted">{{ $group['count'] }} {{ \Illuminate\Support\Str::plural('match', $group['count']) }}@if($group['breakdown']) · {{ $group['breakdown']['access'] }} access · {{ $group['breakdown']['committee'] }} committee @endif</span>
          </x-slot:actions>
          <ul class="dashboard-queue search-results-list">
            @foreach($group['items'] as $item)
              <li>
                <div>
                  <a href="{{ $item['url'] }}" class="cr-card-title"><x-icon :name="$item['icon']" /> <strong>{{ $item['title'] }}</strong></a>
                  <span class="muted">{{ $item['meta'] }}</span>
                  @if($item['description'] ?? null)<span class="muted">{{ $item['description'] }}</span>@endif
                </div>
                @if($item['status'] ?? null)
                  <x-ui.status-badge :status="$item['status']" />
                @endif
              </li>
            @endforeach
          </ul>
        </x-ui.card>
      @endif
    @endforeach
  @endif
</div>
@endsection
