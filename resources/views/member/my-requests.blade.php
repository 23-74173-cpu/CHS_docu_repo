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
    <x-ui.list-view-toggle label="My request view" controls="member-my-requests" />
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
                @include('committee-requests._card', ['prefix' => 'member', 'manageOwnRequest' => true])
              @else
                @include('requests._card', ['prefix' => 'member'])
                @include('requests._overview', ['prefix' => 'member', 'committeeAbbr' => $committeeAbbr])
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
                    $rowStatus = $isCommittee ? ($req->isPending() ? $req->stageLabel() : ($req->completed_at ? 'Completed' : ucfirst($req->status))) : $req->lifecycleLabel();
                  @endphp
                  <tr>
                    <td data-label="Request"><span class="list-table-ref">{{ $reference }} · {{ $isCommittee ? 'Committee request' : 'Document request' }}</span><span class="list-table-title">{{ $req->subject }}</span></td>
                    <td data-label="Routing">@if($isCommittee){{ $committeeAbbr[$req->committee_key] ?? strtoupper($req->committee_key) }}@else{{ $committeeAbbr[$req->from_committee_key] ?? strtoupper($req->from_committee_key) }} → {{ $committeeAbbr[$req->to_committee_key] ?? strtoupper($req->to_committee_key) }}@endif</td>
                    <td data-label="Submitted"><time datetime="{{ $req->created_at->toIso8601String() }}">{{ $req->created_at->format('M j, Y') }}</time></td>
                    <td data-label="Status"><x-ui.status-badge :status="$req->status" :label="$rowStatus" />@if($req->isOverdue())<x-ui.status-badge status="overdue" label="Overdue" />@endif</td>
                    <td data-label="Action" class="list-table-actions">
                      @can('view', $req)
                        @if($isCommittee)
                          <a class="btn btn-small btn-outline" href="{{ route('member.committee-requests.show', $req) }}" aria-label="Open details for {{ $reference }}">View details</a>
                        @else
                          @php
                            $documentDetailUrl = route('member.requests.show', $req).'?'.http_build_query([...request()->query(), 'origin' => 'my-requests']);
                          @endphp
                          <a class="btn btn-small btn-outline" href="{{ $documentDetailUrl }}" aria-label="Open details for {{ $reference }}">View details</a>
                        @endif
                      @endcan
                      @if($isCommittee)
                        @include('committee-requests._management-actions', ['prefix' => 'member'])
                      @endif
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
          <div class="document-pagination">{{ $requests->links() }}</div>
        @endif
        <div class="document-list-footer">
          <p class="list-count" role="status">{{ $requests->total() }} {{ \Illuminate\Support\Str::plural('request', $requests->total()) }}<span class="list-count-order"> · Newest first</span></p>
        </div>
      </section>
    </x-ui.tab-panels>
  </x-ui.connected>
</div>
@push('quick-actions')
  @can('createRequest', \App\Models\DocumentRequest::class)
    <button type="button" class="qa-item" data-open-modal="newRequestModal"><x-icon name="documents" /><span>Document request</span></button>
  @endcan
  @can('create', \App\Models\CommitteeRequest::class)
    <button type="button" class="qa-item" data-open-modal="committeePickerModal"><x-icon name="content" /><span>Committee request</span></button>
  @endcan
@endpush
<x-quick-actions />

<x-modal id="newRequestModal" title="New document request" panel-class="request-create-modal">
  <p class="muted" style="margin-bottom:1rem">Start a new document request.</p>
  <form class="request-create-form" method="POST" action="{{ route('member.requests.store') }}"
    data-confirm data-confirm-title="Send request?" data-confirm-message="The target committee can approve or decline." data-confirm-action="Send request" data-confirm-variant="default">
    @csrf
    <div class="field request-create-target">
      <label for="nr-to">Target committee</label>
      <select id="nr-to" name="to_committee_key" required>
        <option value="">Select a committee</option>
        @foreach(\App\Services\CommitteeRegistry::all() as $key => $c)
          <option value="{{ $key }}" {{ old('to_committee_key') === $key ? 'selected' : '' }}>{{ $c['label'] }}</option>
        @endforeach
      </select>
    </div>
    <div class="field request-create-type">
      <label for="nr-type">Requested item</label>
      <select id="nr-type" name="type" required data-request-type>
        <option value="document_access" {{ old('type', 'document_access') === 'document_access' ? 'selected' : '' }}>General document access</option>
        <option value="other" {{ old('type') === 'other' ? 'selected' : '' }}>Other</option>
      </select>
    </div>
    <div class="field request-create-subject">
      <label for="nr-subject">Subject</label>
      <input id="nr-subject" type="text" name="subject" value="{{ old('subject') }}" required maxlength="160" data-character-count placeholder="Q3 budget figures" />
    </div>
    <div class="field request-create-purpose">
      <label for="nr-purpose">Purpose</label>
      <textarea id="nr-purpose" name="purpose" required maxlength="2000" data-character-count placeholder="Why do you need access?">{{ old('purpose') }}</textarea>
    </div>
    <div class="uim-modal-foot request-create-footer">
      <button type="button" class="btn btn-quiet" data-close-modal>Cancel</button>
      <button type="submit" class="btn btn-primary">Send request</button>
    </div>
  </form>
</x-modal>

<x-modal id="committeePickerModal" title="Choose a committee" panel-class="cr-modal-panel">
  <p class="muted">Select which committee should receive your request. You will continue to that committee's request form.</p>
    @php
      $logoMap = [
          'cfim' => '/assets/logos/cfim-source.jpg',
          'chear' => '/assets/logos/chear-source.jpg',
          'cads' => '/assets/logos/cads-source.jpg',
      ];
      $committeeOptions = \App\Services\CommitteeRegistry::submissionEntries();
      $operational = collect($committeeOptions)->filter(fn ($c) => !($c['demo'] ?? false));
      $demo = collect($committeeOptions)->filter(fn ($c) => ($c['demo'] ?? false));
    @endphp
  <div class="operational-committees" aria-label="Operational committees">
    <h3 class="section-kicker">Operational committees</h3>
    <p class="section-subtext">These committees are verified and can receive official requests.</p>
    <div class="committee-grid" role="grid" aria-roledescription="committee cards">
      @foreach($operational as $committeeKey => $committee)
        @php
          $logoPath = $logoMap[$committeeKey] ?? null;
          $createUrl = route('member.committee-requests.create', $committeeKey);
        @endphp
        <a
          class="committee-card"
          href="{{ $createUrl }}"
          data-committee-key="{{ $committeeKey }}"
          aria-label="{{ $committee['label'] }} committee"
          @if(Request::url() === $createUrl)
            aria-current="page"
          @endif
        >
          <div class="committee-logo">
            @if($logoPath)
              <x-ui.img :src="$logoPath" :alt="$committee['abbr'].' logo'" width="40" height="40" />
            @endif
            @if(!$logoPath)
              <span class="committee-logo-fallback" aria-hidden="true">{{ $committee['abbr'] }}</span>
            @endif
          </div>
          <div class="committee-info">
            <div class="committee-acronym">{{ $committee['abbr'] }}</div>
            <div class="committee-name">{{ Str::of($committee['name'])->words(3) }}</div>
          </div>
        </a>
      @endforeach
    </div>
  </div>
  @if($demo->count())
    <details class="demo-committees" open aria-labelledby="demo-committees-label">
      <summary id="demo-committees-label">Demo / Unverified committees</summary>
      <p class="section-subtext compact">Only visible when demo mode is enabled. These are placeholder entries and are not official council identities.</p>
      <div class="committee-grid" role="grid" aria-roledescription="committee cards">
        @foreach($demo as $committeeKey => $committee)
          @php
            $createUrl = route('member.committee-requests.create', $committeeKey);
          @endphp
          <a
            class="committee-card committee-card--demo"
            href="{{ $createUrl }}"
            data-committee-key="{{ $committeeKey }}"
            aria-label="{{ $committee['label'] }} committee"
          >
            <div class="committee-logo">
              <span class="committee-logo-fallback" aria-hidden="true">{{ $committee['abbr'] }}</span>
            </div>
            <div class="committee-info">
              <div class="committee-acronym">{{ $committee['abbr'] }}</div>
              <div class="committee-name compact">{{ Str::of($committee['name'])->words(2) }}</div>
            </div>
            <span class="demo-badge">DEMO / UNVERIFIED</span>
          </a>
        @endforeach
      </div>
    </details>
  @endif
  <x-slot:footer>
    <button type="button" class="btn btn-quiet" data-close-modal>Cancel</button>
  </x-slot:footer>
</x-modal>
@endsection
