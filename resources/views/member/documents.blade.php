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

@if(!$activeCommittee)
  <div class="empty">Your account is not assigned to a committee yet, so there are no documents to show. Document access unlocks after an administrator assigns you.</div>
@else
<div class="stack">
  <nav class="actions" aria-label="Document tabs" style="margin-top:0;margin-bottom:0">
    <a class="btn {{ $tab === 'owned' ? 'btn-primary' : 'btn-quiet' }}" href="{{ route('member.documents', ['tab' => 'owned']) }}">My committee</a>
    <a class="btn {{ $tab === 'shared' ? 'btn-primary' : 'btn-quiet' }}" href="{{ route('member.documents', ['tab' => 'shared']) }}">Shared with us</a>
  </nav>

  <div class="card">
    <span class="filters-label" id="memberDocFiltersLabel">Filters</span>
    <form method="GET" action="{{ route('member.documents') }}" class="filter-grid filter-grid-3" role="search" aria-labelledby="memberDocFiltersLabel" aria-controls="documentResults" data-document-filter>
      <input type="hidden" name="tab" value="{{ $tab }}" />
      <div class="field span-2">
        <label for="q">Search title or description</label>
        <span class="search-wrap"><x-icon name="search" /><input id="q" type="search" name="q" value="{{ request('q') }}" placeholder="Report, budget, minutes" /></span>
      </div>
      <div class="field">
        <label for="type">Type</label>
        <select id="type" name="type">
          <option value="">All types</option>
          @foreach($typeKinds as $kind => $label)
            <option value="{{ $kind }}" {{ request('type') === $kind ? 'selected' : '' }}>{{ $label }}</option>
          @endforeach
        </select>
      </div>
      <div class="filter-actions">
        <a class="btn btn-quiet" href="{{ route('member.documents', ['tab' => $tab]) }}" data-document-reset>Reset</a>
        <button class="btn btn-primary" type="submit"><x-icon name="search" />Filter</button>
      </div>
    </form>
  </div>

  <x-ui.lazy-section label="Document list" minHeight="18rem">
    @fragment('document-results')
      @include('documents._results', [
        'prefix' => 'member',
        'resetUrl' => route('member.documents', ['tab' => $tab]),
      ])
    @endfragment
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

@endif
@endsection
