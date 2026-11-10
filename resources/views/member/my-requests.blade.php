@extends('layouts.member')

@section('title', 'My requests')

@section('content')
@php
  $typeUrl = fn ($value) => route('member.my-requests', array_merge(request()->except(['page', 'type']), ['type' => $value]));
@endphp
<div class="stack ui-stack my-requests-workspace">
  <x-page-header title="My requests" subtitle="Your own committee and document submissions. Committee queues remain separate." />

  <x-ui.connected label="My requests">
    <x-ui.tabs label="My request types" data-link-tabs>
      <x-ui.tab :href="$typeUrl('all')" :active="$type === 'all'">All Requests</x-ui.tab>
      <x-ui.tab :href="$typeUrl('committee')" :active="$type === 'committee'">Committee Requests</x-ui.tab>
      <x-ui.tab :href="$typeUrl('document')" :active="$type === 'document'">Document Requests</x-ui.tab>
    </x-ui.tabs>
    <x-ui.tab-panels class="results-panel results-panel--embedded">
  <div class="page-search-source" data-page-search-source>
    <form method="GET" action="{{ route('member.my-requests') }}" class="header-search" role="search" aria-label="Search my requests" data-page-search data-header-search data-sync-target="[data-my-request-filter]">
      @foreach(request()->except(['q', 'page']) as $key => $value)
        @if(is_scalar($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}" />@endif
      @endforeach
      <label class="visually-hidden" for="my-request-search">Search my requests</label>
      <span class="search-wrap"><x-icon name="search" /><input id="my-request-search" type="search" name="q" value="{{ request('q') }}" maxlength="100" placeholder="Search title or CR / DR reference" /></span>
    </form>
  </div>
      <x-ui.filter-card label="Filters" label-id="myRequestFiltersLabel" data-topbar-control>
        <form method="GET" action="{{ route('member.my-requests') }}" class="filter-grid" aria-labelledby="myRequestFiltersLabel" data-my-request-filter>
          <input type="hidden" name="type" value="{{ $type }}" />
          <input type="hidden" name="q" value="{{ request('q') }}" />
          <div class="field"><label for="my-request-status">Status</label><select id="my-request-status" name="status">
            <option value="">All statuses</option>
            @foreach(['pending', 'approved', 'declined', 'cancelled'] as $status)
              <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
            @endforeach
          </select></div>
          <div class="field"><label for="my-request-from">From date</label><input id="my-request-from" type="date" name="date_from" value="{{ request('date_from') }}" /></div>
          <div class="field"><label for="my-request-to">To date</label><input id="my-request-to" type="date" name="date_to" value="{{ request('date_to') }}" /></div>
          <div class="filter-actions"><button class="btn btn-primary" type="submit">Apply filters</button><a class="btn btn-outline" href="{{ route('member.my-requests', ['type' => $type]) }}">Clear filters</a></div>
        </form>
      </x-ui.filter-card>

      <section class="request-results is-card-view" data-list-view data-list-view-key="member-my-requests" data-list-view-default="cards" aria-label="My request results">
        <x-ui.list-context :filters="array_filter(['Search' => request('q'), 'Status' => request('status'), 'From' => request('date_from'), 'To' => request('date_to')])" sort="Date · newest first" />
        <div class="document-list-head">
          <p class="list-count" role="status">{{ $requests->total() }} {{ \Illuminate\Support\Str::plural('request', $requests->total()) }}<span class="list-count-order"> · Newest first</span></p>
          <x-ui.list-view-toggle label="My request view" />
        </div>
        @if($requests->isEmpty())
          @if(request()->filled('q') || request()->filled('status') || request()->filled('date_from') || request()->filled('date_to'))
            <x-ui.empty-state icon="search" title="No matching requests" description="Try adjusting your search or clearing your filters." size="sm">
              <x-slot:action><a class="btn btn-outline" href="{{ route('member.my-requests', ['type' => $type]) }}">Clear filters</a></x-slot:action>
            </x-ui.empty-state>
          @else
            <x-ui.empty-state icon="inbox" title="No submissions yet" description="Your requests will appear here after submission. Only submissions you can still access are listed." size="sm" />
          @endif
        @else
          <div class="request-list">
            @foreach($requests as $req)
              @if($req instanceof \App\Models\CommitteeRequest)
                @include('committee-requests._card', ['prefix' => 'member'])
              @else
                @include('requests._card', ['prefix' => 'member'])
                @include('requests._detail-modal', ['prefix' => 'member', 'canDecide' => auth()->user()->can('decide', $req), 'approveDocs' => collect()])
              @endif
            @endforeach
          </div>
          <div class="list-table-wrap">
            <table class="list-table">
              <caption class="visually-hidden">Your committee and document requests, newest first</caption>
              <thead><tr><th scope="col">Request</th><th scope="col">Routing</th><th scope="col">Submitted</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead>
              <tbody>
                @foreach($requests as $req)
                  @php
                    $isCommittee = $req instanceof \App\Models\CommitteeRequest;
                    $reference = $isCommittee ? $req->reference() : 'DR-'.$req->id;
                    $detailId = $isCommittee ? 'committee-request-member-'.$req->id : 'reqModal-'.$req->id;
                    $rowStatus = $isCommittee ? ($req->isPending() ? $req->stageLabel() : ($req->completed_at ? 'Completed' : ucfirst($req->status))) : $req->lifecycleLabel();
                  @endphp
                  <tr>
                    <td data-label="Request"><span class="list-table-ref">{{ $reference }} · {{ $isCommittee ? 'Committee request' : 'Document request' }}</span><span class="list-table-title">{{ $req->subject }}</span></td>
                    <td data-label="Routing">@if($isCommittee){{ $committeeAbbr[$req->committee_key] ?? strtoupper($req->committee_key) }}@else{{ $committeeAbbr[$req->from_committee_key] ?? strtoupper($req->from_committee_key) }} → {{ $committeeAbbr[$req->to_committee_key] ?? strtoupper($req->to_committee_key) }}@endif</td>
                    <td data-label="Submitted"><time datetime="{{ $req->created_at->toIso8601String() }}">{{ $req->created_at->format('M j, Y') }}</time></td>
                    <td data-label="Status"><x-ui.status-badge :status="$req->status" :label="$rowStatus" />@if($req->isOverdue())<x-ui.status-badge status="overdue" label="Overdue" />@endif</td>
                    <td data-label="Action" class="list-table-actions">@can('view', $req)<button type="button" class="btn btn-small btn-outline" data-open-modal="{{ $detailId }}" aria-haspopup="dialog" aria-label="Open details for {{ $reference }}">Open details</button>@endcan</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
          <div class="document-pagination">{{ $requests->links() }}</div>
        @endif
      </section>
    </x-ui.tab-panels>
  </x-ui.connected>
</div>
@endsection
