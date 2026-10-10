@extends('layouts.member')

@section('title', 'Requests')

@section('content')
@php
  $tabQuery = fn ($t) => route('member.requests', array_merge(collect(request()->query())->except('page')->all(), ['tab' => $t]));
  $baseQuery = fn ($except) => route('member.requests', collect(request()->query())->except($except)->all());
  $chips = [];
  if (request()->filled('q')) $chips[] = ['label' => 'Search: '.request('q'), 'url' => $baseQuery('q')];
  if (request()->filled('status')) $chips[] = ['label' => ucfirst(request('status')), 'url' => $baseQuery('status')];
  if (request()->filled('committee')) $chips[] = ['label' => $committeeAbbr[request('committee')] ?? request('committee'), 'url' => $baseQuery('committee')];
  if (request()->filled('date_from') || request()->filled('date_to')) $chips[] = ['label' => trim((request('date_from') ?? '…').' – '.(request('date_to') ?? '…')), 'url' => route('member.requests', collect(request()->query())->except(['date_from', 'date_to'])->all())];
  if (request()->boolean('mine')) $chips[] = ['label' => 'Mine only', 'url' => $baseQuery('mine')];
  $hasFilters = $chips !== [];
@endphp
<div class="stack">
<x-page-header title="Requests" subtitle="Ask other committees for access, or offer your documents.">
  <x-slot:actions>
    <button type="button" class="btn btn-primary" data-open-modal="newRequestModal"><x-icon name="plus" />New request</button>
  </x-slot:actions>
</x-page-header>

<nav class="actions" aria-label="Request tabs" style="margin-top:0;margin-bottom:0">
  <a class="btn {{ $tab === 'incoming' ? 'btn-primary' : 'btn-quiet' }}" href="{{ $tabQuery('incoming') }}">Incoming</a>
  <a class="btn {{ $tab === 'outgoing' ? 'btn-primary' : 'btn-quiet' }}" href="{{ $tabQuery('outgoing') }}">Outgoing</a>
  <a class="btn {{ $tab === 'offers' ? 'btn-primary' : 'btn-quiet' }}" href="{{ $tabQuery('offers') }}">Offers</a>
</nav>

<div class="card">
  <span class="filters-label" id="reqFiltersLabel">Filters</span>
  <form method="GET" action="{{ route('member.requests') }}" class="filter-grid" role="search" aria-labelledby="reqFiltersLabel">
    <input type="hidden" name="tab" value="{{ $tab }}" />
    <div class="field span-2">
      <label for="q">Search subject or reference</label>
      <span class="search-wrap"><x-icon name="search" /><input id="q" type="search" name="q" value="{{ request('q') }}" placeholder="Subject or reference no." /></span>
    </div>
    <div class="field">
      <label for="status">Status</label>
      <select id="status" name="status" data-auto-submit>
        <option value="">All statuses</option>
        @foreach($statuses as $s)
          <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
        @endforeach
      </select>
    </div>
    <div class="field">
      <label for="committee">Other committee</label>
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
    <div class="field">
      <label for="mine" style="font-weight:400;display:flex;gap:.5rem;align-items:center;margin:0;min-height:2.75rem">
        <input id="mine" type="checkbox" name="mine" value="1" {{ request()->boolean('mine') ? 'checked' : '' }} data-auto-submit /> Mine only
      </label>
    </div>
    <div class="filter-actions">
      <a class="btn btn-ghost" href="{{ route('member.requests', ['tab' => $tab]) }}">Reset</a>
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
<x-ui.lazy-section label="Requests" minHeight="16rem">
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
          <tr>
            <th>Subject</th>
            <th>{{ $tab === 'incoming' ? 'From' : ($tab === 'outgoing' ? 'To' : 'Direction') }}</th>
            <th>Date</th><th>Status</th>
            <th><span class="visually-hidden">Actions</span></th>
          </tr>
        </thead>
        <tbody>
          @foreach($requests as $req)
            <tr>
              <td>
                <strong>{{ $req->subject }}</strong>
                <div class="muted" style="font-size:.8rem">{{ \Illuminate\Support\Str::limit($req->purpose, 80) }}</div>
                @if($req->reference_no)<div class="muted" style="font-size:.8rem">Ref: {{ $req->reference_no }}</div>@endif
              </td>
              <td class="muted">
                @if($tab === 'offers')
                  {{ $committeeAbbr[$req->from_committee_key] ?? $req->from_committee_key }} → {{ $committeeAbbr[$req->to_committee_key] ?? $req->to_committee_key }}
                @elseif($tab === 'incoming')
                  {{ $committeeAbbr[$req->from_committee_key] ?? $req->from_committee_key }}
                @else
                  {{ $committeeAbbr[$req->to_committee_key] ?? $req->to_committee_key }}
                @endif
              </td>
              <td class="muted">{{ $req->created_at->diffForHumans() }}</td>
              <td><span class="badge {{ $req->status === 'pending' ? '' : 'badge-muted' }}">{{ ucfirst($req->status) }}</span></td>
              <td>
                <span class="row-actions">
                  <button type="button" class="btn btn-small btn-quiet" title="View details" data-open-modal="reqModal-{{ $req->id }}">Details</button>
                  @if($req->isPending() && (int) $req->created_by === (int) auth()->id())
                    <form method="POST" action="{{ route('member.requests.cancel', $req) }}"
                      data-confirm data-confirm-title="Cancel request?" data-confirm-message="The request is withdrawn." data-confirm-action="Cancel request" data-confirm-variant="danger">
                      @csrf
                      <button class="btn btn-small btn-danger" type="submit">Cancel</button>
                    </form>
                  @endif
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
      @if($hasFilters)
        <p>No requests match your filters.</p>
        <p style="margin-top:.75rem"><a class="btn btn-quiet" href="{{ route('member.requests', ['tab' => $tab]) }}">Reset filters</a></p>
      @else
        <p>No {{ $tab }} requests yet.</p>
        <p style="margin-top:.75rem"><button type="button" class="btn btn-outline" data-open-modal="newRequestModal"><x-icon name="plus" />New request</button></p>
      @endif
    </div>
  @endif
</x-ui.lazy-section>
</div>
</div>

@foreach($requests as $req)
  @include('requests._detail-modal', [
    'req' => $req,
    'prefix' => 'member',
    'canDecide' => auth()->user()->can('decide', $req),
    'approveDocs' => $ownDocs,
    'committeeAbbr' => $committeeAbbr,
  ])
@endforeach

@foreach($requests as $req)
  @include('requests._detail-modal', [
    'req' => $req,
    'prefix' => 'member',
    'canDecide' => auth()->user()->can('decide', $req),
    'approveDocs' => $ownDocs,
    'committeeAbbr' => $committeeAbbr,
  ])
@endforeach

<x-modal id="newRequestModal" title="New request" wide="true">
  <p class="muted" style="margin-bottom:1rem">Ask another committee for document access. They choose what to share, if anything.</p>
  <form method="POST" action="{{ route('member.requests.store') }}"
    data-confirm data-confirm-title="Send request?" data-confirm-message="The target committee can approve or decline." data-confirm-action="Send request" data-confirm-variant="default">
    @csrf
    <div class="field">
      <label for="nr-to">Target committee</label>
      <select id="nr-to" name="to_committee_key" required>
        <option value="">Select a committee</option>
        @foreach($committees as $id => $label)
          <option value="{{ $id }}" {{ old('to_committee_key') === $id ? 'selected' : '' }}>{{ $label }}</option>
        @endforeach
      </select>
    </div>
    <div class="field">
      <label for="nr-subject">Subject</label>
      <input id="nr-subject" type="text" name="subject" value="{{ old('subject') }}" required maxlength="160" placeholder="Q3 budget figures" />
    </div>
    <div class="field">
      <label for="nr-purpose">Purpose</label>
      <textarea id="nr-purpose" name="purpose" required maxlength="2000" placeholder="Why do you need access?">{{ old('purpose') }}</textarea>
    </div>
    <div class="field">
      <label for="nr-ref">Reference number (optional)</label>
      <input id="nr-ref" type="text" name="reference_no" value="{{ old('reference_no') }}" maxlength="60" />
    </div>
    <div class="uim-modal-foot">
      <button type="button" class="btn btn-quiet" data-close-modal>Cancel</button>
      <button type="submit" class="btn btn-primary">Send request</button>
    </div>
  </form>
</x-modal>

@endsection
