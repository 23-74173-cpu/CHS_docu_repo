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
  // Only reopen a saved draft that is present in this policy-scoped result set.
  $openRequestId = (int) ($openRequestId ?? 0);
  $openRequestModal = $openRequestId > 0 && $requests->getCollection()->contains(fn ($row): bool => (int) $row->id === $openRequestId)
      ? 'committee-request-'.$prefix.'-'.$openRequestId
      : null;
@endphp
<section class="request-results is-card-view" id="committeeRequestResults" data-committee-request-results data-list-view data-list-view-key="{{ $prefix }}-committee-requests" data-list-view-default="cards" aria-busy="false" tabindex="-1" @if($openRequestModal) data-open-request-modal="{{ $openRequestModal }}" @endif>
  <div class="request-results-progress" data-committee-request-progress aria-hidden="true"><span></span></div>

  <x-ui.list-context :filters="$contextFilters" :sort="$contextSort" />

  <div class="document-list-shell">
    <div class="document-list-head">
      <div class="document-list-tools">
        <div class="topbar-sort-menu" data-topbar-control aria-label="Sort submissions">
          <label class="topbar-sort-label" for="committee-request-sort-{{ $prefix }}">Sort by</label>
          <select id="committee-request-sort-{{ $prefix }}" data-topbar-sort aria-label="Sort submissions">
            <option value="{{ request()->fullUrlWithQuery(['sort' => 'subject', 'dir' => 'asc']) }}" @selected($sort === 'subject' && $dir === 'asc')>Subject · A–Z</option>
            <option value="{{ request()->fullUrlWithQuery(['sort' => 'subject', 'dir' => 'desc']) }}" @selected($sort === 'subject' && $dir === 'desc')>Subject · Z–A</option>
            <option value="{{ request()->fullUrlWithQuery(['sort' => 'created_at', 'dir' => 'desc']) }}" @selected($sort === 'created_at' && $dir === 'desc')>Date · newest first</option>
            <option value="{{ request()->fullUrlWithQuery(['sort' => 'created_at', 'dir' => 'asc']) }}" @selected($sort === 'created_at' && $dir === 'asc')>Date · oldest first</option>
          </select>
        </div>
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
                $tableShowUrl = $prefix === 'admin' ? 'admin.committee-requests.show' : 'member.committee-requests.show';
                $tableShowLink = route($tableShowUrl, $request);
                if (!empty(collect(request()->query())->except(['page'])->all())) {
                    $tableShowLink .= '?' . http_build_query(collect(request()->query())->except(['page'])->all());
                }
              @endphp
              <tr>
                <td data-label="Submission"><span class="list-table-ref">{{ $request->reference() }}</span><span class="list-table-title"><a href="{{ $tableShowLink }}">{{ $request->subject }}</a></span></td>
                <td data-label="Committee">{{ $committeeAbbr[$request->committee_key] ?? strtoupper($request->committee_key) }}</td>
                <td data-label="Requester">{{ $request->creator?->name ?? $request->requester_name ?? 'Former member' }}</td>
                <td data-label="Submitted">{{ $request->created_at->diffForHumans() }}</td>
                <td data-label="Status"><x-ui.status-badge :status="$request->status" :label="$tableStatus" />@if($request->isOverdue())<x-ui.status-badge status="overdue" label="Overdue" />@endif</td>
                <td class="list-table-actions" data-label="Action"><a class="btn btn-small btn-quiet" href="{{ $tableShowLink }}">Open</a></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      @foreach($requests as $request)
        @include('committee-requests._overview', ['req' => $request])
      @endforeach
      <div class="document-pagination">{{ $requests->links() }}</div>
    @else
      @php
        if ($hasFilters) {
            $emptyTitle = 'No matching submissions';
            $emptyDescription = 'Try adjusting your search or clearing your filters.';
        } else {
            $emptyTitle = 'No submissions yet';
            $emptyDescription = 'Submissions appear here once your committee files them.';
        }
      @endphp
      <x-ui.empty-state :icon="$hasFilters ? 'search' : 'content'" :title="$emptyTitle" :description="$emptyDescription" variant="section" size="sm">
        @if($hasFilters && !empty($resetUrl))
          <x-slot:action><a class="btn btn-outline" href="{{ $resetUrl }}">Clear filters</a></x-slot:action>
        @endif
      </x-ui.empty-state>
    @endif
    <div class="document-list-footer">
      <p class="list-count" role="status">{{ $requests->total() }} {{ \Illuminate\Support\Str::plural('submission', $requests->total()) }}</p>
    </div>
  </div>
</section>
