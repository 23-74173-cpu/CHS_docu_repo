@php
  $contextFilters = collect([
      'Search' => request('q'),
      'Status' => request('status') ? ucfirst(str_replace('_', ' ', (string) request('status'))) : null,
      'Committee' => request('committee') ? ($committeeAbbr[request('committee')] ?? strtoupper((string) request('committee'))) : null,
      'From' => request('date_from'),
      'To' => request('date_to'),
      'Overdue' => request()->boolean('overdue') ? 'Only overdue' : null,
  ])->filter(fn ($value): bool => $value !== null && $value !== '')->all();
  $contextSort = (request('sort', 'created_at') === 'subject' ? 'Subject' : 'Date').' · '.(strtolower((string) request('dir', 'desc')) === 'asc' ? 'oldest first' : 'newest first');
@endphp
<section class="request-results is-card-view" id="committeeRequestResults" data-committee-request-results data-list-view data-list-view-key="{{ $prefix }}-committee-requests" data-list-view-default="cards" aria-busy="false" tabindex="-1">
  <div class="request-results-progress" data-committee-request-progress aria-hidden="true"><span></span></div>

  <x-ui.list-context :filters="$contextFilters" :sort="$contextSort" />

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
      <div class="document-list-tools">
        <div class="topbar-sort-menu" data-topbar-control aria-label="Sort submissions">
          <label class="topbar-sort-label" for="committee-request-sort-{{ $prefix }}">Sort by</label>
          <select id="committee-request-sort-{{ $prefix }}" data-topbar-sort aria-label="Sort submissions">
            <option value="{{ $sortUrl('subject') }}" @selected($sort === 'subject')>Subject{{ $sort === 'subject' ? $arrow('subject') : '' }}</option>
            <option value="{{ $sortUrl('created_at') }}" @selected($sort === 'created_at')>Date{{ $sort === 'created_at' ? $arrow('created_at') : '' }}</option>
          </select>
        </div>
        <x-ui.list-view-toggle label="Submission view" />
      </div>
    </div>

    @if($requests->count())
      <div class="request-list" data-committee-request-grid>
        @foreach($requests as $request)
          @include('committee-requests._card', [
              'req' => $request,
              'renderDetails' => false,
             'prefix' => $prefix,
             'committeeAbbr' => $committeeAbbr,
              'assigneeOptions' => $assigneeOptions,
              'approverOptions' => $approverOptions,
          ])
        @endforeach
      </div>
      <div class="list-table-wrap">
        <table class="list-table">
          <thead><tr><th scope="col">Submission</th><th scope="col">Committee</th><th scope="col">Requester</th><th scope="col">Submitted</th><th scope="col">Status</th><th scope="col"><span class="visually-hidden">Action</span></th></tr></thead>
          <tbody>
            @foreach($requests as $request)
              @php
                $tableStatus = $request->isPending() ? $request->stageLabel() : ($request->completed_at ? 'Completed' : ucfirst($request->status));
                $tableModal = 'committee-request-'.$prefix.'-'.$request->id;
              @endphp
              <tr>
                <td data-label="Submission"><span class="list-table-ref">{{ $request->reference() }}</span><span class="list-table-title"><button type="button" data-open-modal="{{ $tableModal }}" aria-haspopup="dialog">{{ $request->subject }}</button></span></td>
                <td data-label="Committee">{{ $committeeAbbr[$request->committee_key] ?? strtoupper($request->committee_key) }}</td>
                <td data-label="Requester">{{ $request->creator?->name ?? $request->requester_name ?? 'Former member' }}</td>
                <td data-label="Submitted">{{ $request->created_at->diffForHumans() }}</td>
                <td data-label="Status"><x-ui.status-badge :status="$request->status" :label="$tableStatus" />@if($request->isOverdue())<x-ui.status-badge status="overdue" label="Overdue" />@endif</td>
                <td class="list-table-actions" data-label="Action"><button type="button" class="btn btn-small btn-quiet" data-open-modal="{{ $tableModal }}">Open</button></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      @foreach($requests as $request)
        @include('committee-requests._details', ['req' => $request])
      @endforeach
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
