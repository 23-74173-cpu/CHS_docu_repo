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
      <details class="topbar-sort-menu explorer-view-menu" data-topbar-control>
        <summary class="explorer-toolbar-button" aria-label="Sort requests" title="Sort requests"><x-icon name="sliders" /></summary>
        <div class="explorer-menu-popover explorer-view-popover">
          <label for="request-sort-{{ $prefix }}">Sort by</label>
          <select id="request-sort-{{ $prefix }}" data-topbar-sort aria-label="Sort requests">
            <option value="{{ $sortUrl('subject') }}" @selected($sort === 'subject')>Subject{{ $sort === 'subject' ? $arrow('subject') : '' }}</option>
            <option value="{{ $sortUrl('created_at') }}" @selected($sort === 'created_at')>Date{{ $sort === 'created_at' ? $arrow('created_at') : '' }}</option>
          </select>
        </div>
      </details>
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
            $emptyDescription = 'Adjust the search or filters above to see more requests.';
            $emptyAction = null;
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
