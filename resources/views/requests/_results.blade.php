<section class="request-results" id="requestResults" data-request-results aria-busy="false" tabindex="-1" @if(($errors->has('document_ids') || $errors->has('response_note')) && old('request_id')) data-open-request-modal="reqModal-{{ (int) old('request_id') }}" @endif>
  <div class="request-results-progress" data-request-progress aria-hidden="true"><span></span></div>

  @if($hasFilters)
    <div class="chips request-filter-chips" aria-label="Active filters">
      @foreach($chips as $chip)
        <span class="chip">{{ $chip['label'] }}<a href="{{ $chip['url'] }}" aria-label="Remove filter {{ $chip['label'] }}"><x-icon name="x" /></a></span>
      @endforeach
    </div>
  @endif

  <div class="document-list-shell">
    <div class="document-list-head">
      <p class="list-count" role="status">{{ $requests->total() }} {{ \Illuminate\Support\Str::plural('item', $requests->total()) }}</p>
      <div class="topbar-sort-menu" data-topbar-control aria-label="Sort requests">
        <span class="topbar-sort-label">Sort by</span>
        <div class="topbar-sort-popover">
          <a href="{{ $sortUrl('subject') }}" @if($sort === 'subject') aria-current="true" @endif>Subject{{ $arrow('subject') }}@if($sort === 'subject') <x-icon name="check" /> @endif</a>
          <a href="{{ $sortUrl('created_at') }}" @if($sort === 'created_at') aria-current="true" @endif>Date{{ $arrow('created_at') }}@if($sort === 'created_at') <x-icon name="check" /> @endif</a>
        </div>
      </div>
    </div>

    @if($requests->count())
      <div class="request-list" data-request-grid>
        @foreach($requests as $req)
          @include('requests._card', [
            'req' => $req,
            'prefix' => $prefix,
            'tab' => $tab,
            'committeeAbbr' => $committeeAbbr,
          ])
        @endforeach
      </div>
      <div class="document-pagination">{{ $requests->links() }}</div>
    @else
      @php
        if ($hasFilters) {
            $emptyTitle = 'No requests match your search or filters.';
            $emptyDescription = 'Try another term, or clear the active filters to see everything.';
            $emptyAction = 'reset';
        } elseif ($prefix === 'member') {
            $emptyTitle = $tab === 'incoming' ? 'No incoming document requests yet.' : ($tab === 'outgoing' ? 'You have not sent any document requests yet.' : 'No document offers yet.');
            $emptyDescription = 'New requests and offers appear here as they are filed.';
            $emptyAction = 'new';
        } else {
            $emptyTitle = 'No requests or offers.';
            $emptyDescription = 'New requests and offers appear here as they are filed.';
            $emptyAction = null;
        }
      @endphp
      <x-ui.empty-state icon="inbox" :title="$emptyTitle" :description="$emptyDescription" variant="section">
        @if($emptyAction === 'new')
          <x-slot:action><button type="button" class="btn btn-outline" data-open-modal="newRequestModal"><x-icon name="plus" />New request</button></x-slot:action>
        @elseif($emptyAction === 'reset')
          <x-slot:action><a class="btn btn-quiet" href="{{ $resetUrl }}">Reset filters</a></x-slot:action>
        @endif
      </x-ui.empty-state>
    @endif
  </div>

  @foreach($requests as $req)
    @include('requests._detail-modal', [
      'req' => $req,
      'prefix' => $prefix,
      'canDecide' => auth()->user()->can('decide', $req),
      'approveDocs' => $prefix === 'admin' ? ($docsByCommittee[$req->to_committee_key] ?? collect()) : $ownDocs,
      'committeeAbbr' => $committeeAbbr,
    ])
  @endforeach
</section>
