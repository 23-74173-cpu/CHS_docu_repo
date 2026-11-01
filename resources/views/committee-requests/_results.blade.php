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
      <div class="topbar-sort-menu" data-topbar-control aria-label="Sort submissions">
        <span class="topbar-sort-label">Sort by</span>
        <div class="topbar-sort-popover">
          <a href="{{ $sortUrl('subject') }}" @if($sort === 'subject') aria-current="true" @endif>Subject{{ $arrow('subject') }}@if($sort === 'subject') <x-icon name="check" /> @endif</a>
          <a href="{{ $sortUrl('created_at') }}" @if($sort === 'created_at') aria-current="true" @endif>Date{{ $arrow('created_at') }}@if($sort === 'created_at') <x-icon name="check" /> @endif</a>
        </div>
      </div>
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
            $emptyDescription = 'Try another term, or clear the active filters to see everything.';
        } else {
            $emptyTitle = 'No committee submissions yet.';
            $emptyDescription = 'Submissions appear here once your committee files them.';
        }
      @endphp
      <x-ui.empty-state icon="content" :title="$emptyTitle" :description="$emptyDescription" variant="section">
        @if($hasFilters)
          <x-slot:action><a class="btn btn-quiet" href="{{ $resetUrl }}">Reset filters</a></x-slot:action>
        @endif
      </x-ui.empty-state>
    @endif
  </div>
</section>
