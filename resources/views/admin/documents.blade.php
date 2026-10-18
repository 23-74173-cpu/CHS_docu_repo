@extends('layouts.admin')

@section('title', 'Documents')

@section('content')
@php
  $sort = request('sort', 'created_at');
  $dir = request('dir', 'desc') === 'asc' ? 'asc' : 'desc';
  $sortUrl = fn ($c) => request()->fullUrlWithQuery(['sort' => $c, 'dir' => ($sort === $c && $dir === 'desc') ? 'asc' : 'desc']);
  $arrow = fn ($c) => $sort === $c ? ($dir === 'asc' ? ' ↑' : ' ↓') : '';
  $baseQuery = fn ($except) => route('admin.documents', collect(request()->query())->except($except)->all());
  $chips = [];
  if (request()->filled('q')) $chips[] = ['label' => 'Search: '.request('q'), 'url' => $baseQuery('q')];
  if (request()->filled('committee')) $chips[] = ['label' => explode(' — ', $committees[request('committee')] ?? request('committee'))[0], 'url' => $baseQuery('committee')];
  if (request()->filled('type')) $chips[] = ['label' => $typeKinds[request('type')] ?? request('type'), 'url' => $baseQuery('type')];
  if (request()->filled('uploader')) $chips[] = ['label' => ($uploaders->firstWhere('id', (int) request('uploader'))->name ?? 'Uploader'), 'url' => $baseQuery('uploader')];
  if (request()->filled('status')) $chips[] = ['label' => ucfirst(str_replace('_', ' ', request('status'))), 'url' => $baseQuery('status')];
  $hasFilters = $chips !== [];
  $committeeAbbr = collect($committees)->mapWithKeys(fn ($label, $id) => [$id => explode(' — ', $label)[0]])->all();
@endphp
<div class="stack admin-documents admin-redesign ui-stack">
<x-page-header title="Documents" subtitle="Every committee document. Upload on behalf of any committee, manage shares, and audit activity." />
<div class="page-search-source" data-page-search-source hidden>
    <form method="GET" action="{{ route('admin.documents') }}" class="header-search" role="search" aria-label="Search documents" data-page-search data-header-search data-sync-target="[data-document-filter]">
      <label class="visually-hidden" for="admin-document-search">Search documents</label>
      <span class="search-wrap"><x-icon name="search" /><input id="admin-document-search" type="search" name="q" value="{{ request('q') }}" placeholder="Search documents" /></span>
    </form>
</div>

<x-ui.filter-card label="Filters" label-id="adminDocFiltersLabel">
  <form method="GET" action="{{ route('admin.documents') }}" class="filter-grid" aria-labelledby="adminDocFiltersLabel" aria-controls="documentResults" data-document-filter>
    <input type="hidden" name="q" value="{{ request('q') }}" />
    <div class="field">
      <label for="committee">Committee</label>
      <select id="committee" name="committee">
        <option value="">All committees</option>
        @foreach($committees as $id => $label)
          <option value="{{ $id }}" {{ request('committee') === $id ? 'selected' : '' }}>{{ $label }}</option>
        @endforeach
      </select>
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
    <div class="field">
      <label for="uploader">Uploader</label>
      <select id="uploader" name="uploader">
        <option value="">Anyone</option>
        @foreach($uploaders as $u)
          <option value="{{ $u->id }}" {{ (string) request('uploader') === (string) $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
        @endforeach
      </select>
    </div>
    <div class="field">
      <label for="status">Status</label>
      <select id="status" name="status">
        <option value="">All statuses</option>
        @foreach($statuses as $s)
          <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $s)) }}</option>
        @endforeach
      </select>
    </div>
    <div class="filter-actions">
      <a class="btn btn-quiet" href="{{ route('admin.documents') }}" data-document-reset>Reset</a>
      <button class="btn btn-primary" type="submit"><x-icon name="search" />Filter</button>
    </div>
  </form>
</x-ui.filter-card>

<x-ui.lazy-section label="Document list" minHeight="12rem">
  @fragment('document-results')
    @include('documents._results', [
      'prefix' => 'admin',
      'activeCommittee' => null,
      'tab' => null,
      'resetUrl' => route('admin.documents'),
    ])
  @endfragment
</x-ui.lazy-section>
</div>

@include('documents._upload-modal', [
  'uploadAction' => route('admin.documents.store'),
  'showCommitteeSelect' => true,
  'committees' => $committees,
  'accept' => '.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.csv,.txt,.png,.jpg,.jpeg,.webp,.zip',
  'acceptHint' => 'PDF, Office, images, text, or ZIP',
  'maxKb' => config('documents.max_kb'),
  'maxMb' => (int) round(config('documents.max_kb') / 1024),
])

@push('quick-actions')
  @can('upload', [\App\Models\Document::class, null])
    <button type="button" class="qa-item" data-qa-click="[data-open-modal='uploadModal']"><x-icon name="upload" /><span>Upload document</span></button>
  @endcan
  <button type="button" class="qa-item" data-qa-click="[data-filter-toggle]"><x-icon name="filter" /><span>Filters</span></button>
  <a class="qa-item" href="{{ route('admin.documents') }}"><x-icon name="x" /><span>Reset filters</span></a>
@endpush
@endsection
