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
      <nav class="document-sort" aria-label="Sort submissions">
        <span>Sort</span>
        <a href="{{ $sortUrl('subject') }}" @if($sort === 'subject') aria-current="true" @endif>Subject{{ $arrow('subject') }}</a>
        <a href="{{ $sortUrl('created_at') }}" @if($sort === 'created_at') aria-current="true" @endif>Date{{ $arrow('created_at') }}</a>
      </nav>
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
      <div class="empty document-empty">
        <p><x-icon name="inbox" /></p>
        @if($hasFilters)
          <p>No submissions match your search or filters.</p>
          <p><a class="btn btn-quiet" href="{{ $resetUrl }}">Reset filters</a></p>
        @else
          <p>No committee submissions yet.</p>
        @endif
      </div>
    @endif
  </div>
</section>
