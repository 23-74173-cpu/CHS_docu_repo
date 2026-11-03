<section class="request-results" id="committeeRequestResults" data-committee-request-results aria-busy="false" tabindex="-1">
  <div class="request-results-progress" data-committee-request-progress aria-hidden="true"><span></span></div>

  @if($hasFilters)
    <div class="chips request-filter-chips" aria-label="Active filters">
      @foreach($chips as $chip)
        <span class="chip">{{ $chip['label'] }}<a href="{{ $chip['url'] }}" aria-label="Remove filter {{ $chip['label'] }}"><x-icon name="x" /></a></span>
      @endforeach
    </div>
  @endif

  <div class="document-list-shell">
    <div class="document-list-head">
      <p class="list-count" role="status">{{ $requests->total() }} {{ \Illuminate\Support\Str::plural('submission', $requests->total()) }}</p>
      <details class="topbar-sort-menu explorer-view-menu" data-topbar-control>
        <summary class="explorer-toolbar-button" aria-label="Sort submissions" title="Sort submissions"><x-icon name="sliders" /></summary>
        <div class="explorer-menu-popover explorer-view-popover">
          <label for="committee-request-sort-{{ $prefix }}">Sort by</label>
          <select id="committee-request-sort-{{ $prefix }}" data-topbar-sort aria-label="Sort submissions">
            <option value="{{ $sortUrl('subject') }}" @selected($sort === 'subject')>Subject{{ $sort === 'subject' ? $arrow('subject') : '' }}</option>
            <option value="{{ $sortUrl('created_at') }}" @selected($sort === 'created_at')>Date{{ $sort === 'created_at' ? $arrow('created_at') : '' }}</option>
          </select>
        </div>
      </details>
    </div>

    @if($requests->count())
      <div class="request-list" data-committee-request-grid>
        @foreach($requests as $request)
          @include('committee-requests._card', [
            'req' => $request,
             'prefix' => $prefix,
             'committeeAbbr' => $committeeAbbr,
              'assigneeOptions' => $assigneeOptions,
              'approverOptions' => $approverOptions,
          ])
        @endforeach
      </div>
      <div class="document-pagination">{{ $requests->links() }}</div>
    @else
      @php
        if ($hasFilters) {
            $emptyTitle = 'No submissions match your search or filters.';
            $emptyDescription = 'Adjust the search or filters above to see more submissions.';
        } else {
            $emptyTitle = 'No committee submissions yet.';
            $emptyDescription = 'Submissions appear here once your committee files them.';
        }
      @endphp
      <x-ui.empty-state icon="content" :title="$emptyTitle" :description="$emptyDescription" variant="section">
      </x-ui.empty-state>
    @endif
  </div>
</section>
