@extends('layouts.admin')

@section('title', 'Requests')

@section('content')
@php
  $baseQuery = fn ($except) => route('admin.requests', collect(request()->query())->except($except)->all());
  $chips = [];
  if (request()->filled('q')) $chips[] = ['label' => 'Search: '.request('q'), 'url' => $baseQuery('q')];
  if (request()->filled('status')) $chips[] = ['label' => ucfirst(request('status')), 'url' => $baseQuery('status')];
  if (request()->filled('kind')) $chips[] = ['label' => ucfirst(request('kind')), 'url' => $baseQuery('kind')];
  if (request()->filled('committee')) $chips[] = ['label' => explode(' — ', $committees[request('committee')] ?? request('committee'))[0], 'url' => $baseQuery('committee')];
  if (request()->filled('date_from') || request()->filled('date_to')) $chips[] = ['label' => trim((request('date_from') ?? '…').' – '.(request('date_to') ?? '…')), 'url' => route('admin.requests', collect(request()->query())->except(['date_from', 'date_to'])->all())];
  $hasFilters = $chips !== [];
@endphp
<div class="stack">
<x-page-header title="Requests" subtitle="Cross-committee access requests and offers. Admins may override any decision." />

<div class="card">
  <span class="filters-label" id="adminReqFiltersLabel">Filters</span>
  <form method="GET" action="{{ route('admin.requests') }}" class="filter-grid" role="search" aria-labelledby="adminReqFiltersLabel">
    <div class="field span-2">
      <label for="q">Search subject or reference</label>
      <span class="search-wrap"><x-icon name="search" /><input id="q" type="search" name="q" value="{{ request('q') }}" placeholder="Subject or reference no." /></span>
    </div>
    <div class="field">
      <label for="status">Status</label>
      <select id="status" name="status" data-auto-submit>
        <option value="">All statuses</option>
        @foreach(['pending', 'approved', 'declined', 'cancelled'] as $s)
          <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
        @endforeach
      </select>
    </div>
    <div class="field">
      <label for="kind">Kind</label>
      <select id="kind" name="kind" data-auto-submit>
        <option value="">Requests + offers</option>
        <option value="request" {{ request('kind') === 'request' ? 'selected' : '' }}>Requests</option>
        <option value="offer" {{ request('kind') === 'offer' ? 'selected' : '' }}>Offers</option>
      </select>
    </div>
    <div class="field">
      <label for="committee">Committee</label>
      <select id="committee" name="committee" data-auto-submit>
        <option value="">All committees</option>
        @foreach($committees as $id => $label)
          <option value="{{ $id }}" {{ request('committee') === $id ? 'selected' : '' }}>{{ $label }}</option>
        @endforeach
      </select>
    </div>
    <div class="field">
      <label for="date_from">From date</label>
      <input id="date_from" type="date" name="date_from" value="{{ request('date_from') }}" />
    </div>
    <div class="field">
      <label for="date_to">To date</label>
      <input id="date_to" type="date" name="date_to" value="{{ request('date_to') }}" />
    </div>
    <div class="filter-actions">
      <a class="btn btn-ghost" href="{{ route('admin.requests') }}">Reset</a>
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
<x-ui.lazy-section label="Requests and offers" minHeight="16rem">
  <x-slot:skeleton>
    <x-ui.skeleton variant="line" width="30%" />
    <x-ui.skeleton variant="table-row" />
    <x-ui.skeleton variant="table-row" />
  </x-slot:skeleton>
  <p class="list-count" role="status" style="margin-top:0">{{ $requests->total() }} {{ \Illuminate\Support\Str::plural('item', $requests->total()) }}</p>
  @if($requests->count())
    <div class="table-scroll" style="margin-top:.75rem">
      <table class="docs-table">
        <thead>
          <tr><th>Kind</th><th>Subject</th><th>From → To</th><th>Date</th><th>Status</th><th><span class="visually-hidden">Actions</span></th></tr>
        </thead>
        <tbody>
          @foreach($requests as $req)
            <tr>
              <td class="muted">{{ ucfirst($req->kind) }}</td>
              <td>
                <strong>{{ $req->subject }}</strong>
                @if($req->reference_no)<div class="muted" style="font-size:.8rem">Ref: {{ $req->reference_no }}</div>@endif
              </td>
              <td class="muted">{{ $req->from_committee_key }} → {{ $req->to_committee_key }}</td>
              <td class="muted">{{ $req->created_at->diffForHumans() }}</td>
              <td><span class="badge {{ $req->status === 'pending' ? '' : 'badge-muted' }}">{{ ucfirst($req->status) }}</span></td>
              <td>
                <span class="row-actions">
                  <button type="button" class="btn btn-small btn-quiet" title="View details" data-open-modal="reqModal-{{ $req->id }}">Details</button>
                </span>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    <div style="margin-top:1rem">{{ $requests->links() }}</div>
  @else
    <div class="empty" style="text-align:center;margin-top:.75rem">
      <p><x-icon name="inbox" /></p>
      <p>{{ $hasFilters ? 'No requests match your filters.' : 'No requests or offers.' }}</p>
      @if($hasFilters)
        <p style="margin-top:.75rem"><a class="btn btn-quiet" href="{{ route('admin.requests') }}">Reset filters</a></p>
      @endif
    </div>
  @endif
</x-ui.lazy-section>
</div>
</div>

@foreach($requests as $req)
  @include('requests._detail-modal', [
    'req' => $req,
    'prefix' => 'admin',
    'canDecide' => $req->isPending(),
    'approveDocs' => $docsByCommittee[$req->to_committee_key] ?? collect(),
    'committeeAbbr' => collect($committees)->mapWithKeys(fn ($label, $id) => [$id => explode(' — ', $label)[0]])->all(),
  ])
@endforeach

@endsection
