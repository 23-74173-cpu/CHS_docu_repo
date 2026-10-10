@extends('layouts.member')

@section('title', 'Documents')

@section('content')
@php
  $sort = request('sort', 'created_at');
  $dir = request('dir', 'desc') === 'asc' ? 'asc' : 'desc';
  $sortUrl = fn ($c) => request()->fullUrlWithQuery(['sort' => $c, 'dir' => ($sort === $c && $dir === 'desc') ? 'asc' : 'desc']);
  $arrow = fn ($c) => $sort === $c ? ($dir === 'asc' ? ' ↑' : ' ↓') : '';
  $baseQuery = fn ($except) => route('member.documents', collect(request()->query())->except($except)->all());
  $chips = [];
  if (request()->filled('q')) $chips[] = ['label' => 'Search: '.request('q'), 'url' => $baseQuery('q')];
  if (request()->filled('type')) $chips[] = ['label' => $typeKinds[request('type')] ?? request('type'), 'url' => $baseQuery('type')];
  $hasFilters = $chips !== [];
@endphp
<x-page-header title="Documents" subtitle="Files owned by your committee and files shared with you.">
  <x-slot:actions>
    <button type="button" class="btn btn-primary" data-open-modal="uploadModal"><x-icon name="upload" />Upload document</button>
  </x-slot:actions>
</x-page-header>

@if(!auth()->user()->committee_key)
  <div class="empty">Your account is not assigned to a committee yet, so there are no documents to show. Document access unlocks after an administrator assigns you.</div>
@else
<div class="stack">
  <nav class="actions" aria-label="Document tabs" style="margin-top:0;margin-bottom:0">
    <a class="btn {{ $tab === 'owned' ? 'btn-primary' : 'btn-quiet' }}" href="{{ route('member.documents', ['tab' => 'owned']) }}">My committee</a>
    <a class="btn {{ $tab === 'shared' ? 'btn-primary' : 'btn-quiet' }}" href="{{ route('member.documents', ['tab' => 'shared']) }}">Shared with us</a>
  </nav>

  <div class="card">
    <span class="filters-label" id="memberDocFiltersLabel">Filters</span>
    <form method="GET" action="{{ route('member.documents') }}" class="filter-grid filter-grid-3" role="search" aria-labelledby="memberDocFiltersLabel">
      <input type="hidden" name="tab" value="{{ $tab }}" />
      <div class="field span-2">
        <label for="q">Search title or description</label>
        <span class="search-wrap"><x-icon name="search" /><input id="q" type="search" name="q" value="{{ request('q') }}" placeholder="Report, budget, minutes" /></span>
      </div>
      <div class="field">
        <label for="type">Type</label>
        <select id="type" name="type" data-auto-submit>
          <option value="">All types</option>
          @foreach($typeKinds as $kind => $label)
            <option value="{{ $kind }}" {{ request('type') === $kind ? 'selected' : '' }}>{{ $label }}</option>
          @endforeach
        </select>
      </div>
      <div class="filter-actions">
        <a class="btn btn-ghost" href="{{ route('member.documents', ['tab' => $tab]) }}">Reset</a>
        <button class="btn btn-primary" type="submit"><x-icon name="search" />Filter</button>
      </div>
    </form>

    @if($hasFilters)
      <div class="chips" aria-label="Active filters">
        @foreach($chips as $chip)
          <span class="chip">{{ $chip['label'] }}<a href="{{ $chip['url'] }}" aria-label="Remove filter {{ $chip['label'] }}"><x-icon name="x" /></a></span>
        @endforeach
      </div>
    @endif
  </div>

  <div class="card">
  <x-ui.lazy-section label="Committee documents" minHeight="16rem">
    <x-slot:skeleton>
      <x-ui.skeleton variant="line" width="30%" />
      <x-ui.skeleton variant="table-row" />
      <x-ui.skeleton variant="table-row" />
    </x-slot:skeleton>
    <p class="list-count" role="status" style="margin-top:0">{{ $documents->total() }} {{ \Illuminate\Support\Str::plural('document', $documents->total()) }}</p>
    @if($documents->count())
      <div class="table-scroll">
        <table class="docs-table">
          <thead>
            <tr>
              <th>File</th>
              <th aria-sort="{{ $sort === 'title' ? ($dir === 'asc' ? 'ascending' : 'descending') : 'none' }}"><a class="sort-link" href="{{ $sortUrl('title') }}">Title<span aria-hidden="true">{{ $arrow('title') }}</span></a></th>
              <th>Uploader</th>
              <th aria-sort="{{ $sort === 'size' ? ($dir === 'asc' ? 'ascending' : 'descending') : 'none' }}"><a class="sort-link" href="{{ $sortUrl('size') }}">Size<span aria-hidden="true">{{ $arrow('size') }}</span></a></th>
              <th aria-sort="{{ $sort === 'created_at' ? ($dir === 'asc' ? 'ascending' : 'descending') : 'none' }}"><a class="sort-link" href="{{ $sortUrl('created_at') }}">Date<span aria-hidden="true">{{ $arrow('created_at') }}</span></a></th>
              <th><span class="visually-hidden">Actions</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach($documents as $doc)
              @php($myShare = $doc->shares->firstWhere('committee_key', auth()->user()->committee_key))
              <tr>
                 <td data-label="Type"><span style="display:inline-flex;gap:.5rem;align-items:center"><x-icon name="file" /><span class="badge badge-muted">{{ strtoupper($doc->extension()) }}</span></span></td>
                 <td data-label="Title">
                   <strong class="doc-title">{{ $doc->title }}</strong>
                  @if($doc->description)<div class="muted" style="font-size:.8rem">{{ \Illuminate\Support\Str::limit($doc->description, 80) }}</div>@endif
              @if($tab === 'shared' && $myShare)
                @php($srcLabels = ['admin' => 'Sent by administrator', 'committee_request' => 'Approved request', 'committee_offer' => 'Shared by committee'])
                <div class="muted" style="font-size:.8rem">{{ $srcLabels[$myShare->source] ?? 'Shared' }} · From {{ $committeeAbbr[$doc->committee_key] ?? $doc->committee_key }} · {{ $myShare->created_at->diffForHumans() }}@if($myShare->note) — “{{ $myShare->note }}”@endif</div>
                <div style="margin-top:.3rem">
                  @if($myShare->expires_at)
                    @php($daysLeft = (int) now()->diffInDays($myShare->expires_at))
                    <span class="badge badge-muted">{{ $daysLeft < 1 ? 'Expires today' : 'Expires in '.$daysLeft.' '.\Illuminate\Support\Str::plural('day', $daysLeft) }}</span>
                  @else
                    <span class="badge badge-muted">No expiry</span>
                  @endif
                </div>
              @endif
                </td>
                 <td data-label="Uploader">
                  <span style="display:inline-flex;gap:.5rem;align-items:center">
                    @if($doc->uploader)<x-avatar :user="$doc->uploader" size="sm" />@endif
                    <span class="muted">{{ $doc->uploaderName() }}</span>
                  </span>
                </td>
                 <td data-label="Size" class="muted">{{ $doc->formatted_size }}</td>
                 <td data-label="Date" class="muted">{{ $doc->created_at->diffForHumans() }}</td>
                 <td data-label="Actions">
                  <span class="row-actions">
                    <a class="btn btn-small btn-outline" title="Download {{ $doc->title }}" href="{{ route('member.documents.download', $doc) }}">Download</a>
                    <button type="button" class="btn btn-small btn-quiet" title="View details" data-open-modal="docModal-{{ $doc->id }}">Details</button>
                    @can('share', $doc)
                      <button type="button" class="btn btn-small btn-quiet" title="Share {{ $doc->title }}" data-open-modal="docModal-{{ $doc->id }}">Share</button>
                    @endcan
                    @can('delete', $doc)
                      <form method="POST" action="{{ route('member.documents.destroy', $doc) }}"
                        data-confirm
                        data-confirm-title="Delete document?"
                        data-confirm-message="“{{ str_replace('"', '', $doc->title) }}” is removed for every committee. This cannot be undone."
                        data-confirm-action="Delete document"
                        data-confirm-variant="danger">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-small btn-danger" type="submit" title="Delete {{ $doc->title }}">Delete</button>
                      </form>
                    @endcan
                  </span>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      <div style="margin-top:1rem">{{ $documents->links() }}</div>
    @else
      <div class="empty" style="text-align:center">
        <p><x-icon name="documents" /></p>
        @if($hasFilters)
          <p>No documents match your filters.</p>
          <p style="margin-top:.75rem"><a class="btn btn-quiet" href="{{ route('member.documents', ['tab' => $tab]) }}">Reset filters</a></p>
        @elseif($tab === 'shared')
          <p>No documents shared with your committee yet.</p>
        @else
          <p>No documents in your committee yet. Upload the first one.</p>
          <p style="margin-top:.75rem"><button type="button" class="btn btn-outline" data-open-modal="uploadModal"><x-icon name="upload" />Upload document</button></p>
        @endif
      </div>
    @endif
  </x-ui.lazy-section>
  </div>
</div>

  @foreach($documents as $doc)
    @include('documents._detail-modal', [
      'doc' => $doc,
      'prefix' => 'member',
      'canShare' => auth()->user()->can('share', $doc),
      'canEdit' => auth()->user()->can('update', $doc),
      'canDelete' => auth()->user()->can('delete', $doc),
      'showActivity' => $doc->committee_key === auth()->user()->committee_key,
      'shareOptions' => $otherCommittees,
      'committeeAbbr' => $committeeAbbr,
    ])
  @endforeach

  @include('documents._upload-modal', [
    'uploadAction' => route('member.documents.store'),
    'showCommitteeSelect' => false,
    'committees' => [],
    'accept' => '.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.csv,.txt,.png,.jpg,.jpeg,.webp,.zip',
    'acceptHint' => 'PDF, Office, images, text, or ZIP',
    'maxKb' => config('documents.max_kb'),
    'maxMb' => (int) round(config('documents.max_kb') / 1024),
  ])

@endif
@endsection
