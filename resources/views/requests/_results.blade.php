@php
  $contextFilters = collect([
      'Search' => request('q'),
      'Status' => request('status') ? ucfirst(str_replace('_', ' ', (string) request('status'))) : null,
      'Type' => request('kind') ? ucfirst((string) request('kind')) : null,
      'Committee' => request('committee') ? ($committeeAbbr[request('committee')] ?? strtoupper((string) request('committee'))) : null,
      'From' => request('date_from'),
      'To' => request('date_to'),
      'Overdue' => request()->boolean('overdue') ? 'Only overdue' : null,
  ])->filter(fn ($value): bool => $value !== null && $value !== '')->all();
  $contextSort = (request('sort', 'created_at') === 'subject' ? 'Subject' : 'Date').' · '.(strtolower((string) request('dir', 'desc')) === 'asc' ? 'oldest first' : 'newest first');
@endphp
<section class="request-results is-card-view" id="requestResults" data-request-results data-list-view data-list-view-key="{{ $prefix }}-requests" data-list-view-default="cards" aria-busy="false" tabindex="-1">
  <div class="request-results-progress" data-request-progress aria-hidden="true"><span></span></div>

  <x-ui.list-context :filters="$contextFilters" :sort="$contextSort" />

  <div class="document-list-shell">
    <div class="document-list-head">
      <div class="document-list-tools">
        <div class="topbar-sort-menu" data-topbar-control aria-label="Sort requests">
          <label class="topbar-sort-label" for="request-sort-{{ $prefix }}">Sort by</label>
          <select id="request-sort-{{ $prefix }}" data-topbar-sort aria-label="Sort requests">
            <option value="{{ request()->fullUrlWithQuery(['sort' => 'subject', 'dir' => 'asc']) }}" @selected($sort === 'subject' && $dir === 'asc')>Subject · A–Z</option>
            <option value="{{ request()->fullUrlWithQuery(['sort' => 'subject', 'dir' => 'desc']) }}" @selected($sort === 'subject' && $dir === 'desc')>Subject · Z–A</option>
            <option value="{{ request()->fullUrlWithQuery(['sort' => 'created_at', 'dir' => 'desc']) }}" @selected($sort === 'created_at' && $dir === 'desc')>Date · newest first</option>
            <option value="{{ request()->fullUrlWithQuery(['sort' => 'created_at', 'dir' => 'asc']) }}" @selected($sort === 'created_at' && $dir === 'asc')>Date · oldest first</option>
          </select>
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
      <div class="list-table-wrap">
        <table class="list-table">
          <thead><tr><th scope="col">Request</th><th scope="col">Requester</th><th scope="col">Submitted</th><th scope="col">Status</th><th scope="col"><span class="visually-hidden">Action</span></th></tr></thead>
          <tbody>
            @foreach($requests as $req)
              <tr>
                @php
                  $detailQuery = collect(request()->query())->except('page')->all();
                  $detailUrl = route($prefix.'.requests.show', $req);
                  if ($detailQuery !== []) $detailUrl .= '?'.http_build_query($detailQuery);
                @endphp
                <td data-label="Request"><span class="list-table-ref">DR-{{ $req->id }}</span><span class="list-table-title"><a href="{{ $detailUrl }}">{{ $req->subject }}</a></span></td>
                <td data-label="Requester">{{ $req->creator?->name ?? 'Former member' }}</td>
                <td data-label="Submitted">{{ $req->created_at->diffForHumans() }}</td>
                <td data-label="Status"><x-ui.status-badge :status="$req->status" :label="$req->lifecycleLabel()" />@if($req->isOverdue())<x-ui.status-badge status="overdue" label="Overdue" />@endif</td>
                <td class="list-table-actions" data-label="Action"><a class="btn btn-small btn-quiet" href="{{ $detailUrl }}">View details</a></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      <div class="document-pagination">{{ $requests->links() }}</div>
    @else
      @php
        // One message per real state: filtered, or the empty tab itself.
        if ($hasFilters) {
            [$emptyIcon, $emptyTitle, $emptyDescription] = ['search', 'No matching requests', 'Try adjusting your search or clearing your filters.'];
        } elseif ($prefix === 'member' && $tab === 'incoming') {
            [$emptyIcon, $emptyTitle, $emptyDescription] = ['inbox', 'No incoming requests', 'Your committee has no incoming document requests to review.'];
        } elseif ($prefix === 'member' && $tab === 'outgoing') {
            [$emptyIcon, $emptyTitle, $emptyDescription] = ['send', 'No outgoing requests', 'Requests your committee sends to other committees appear here.'];
        } elseif ($prefix === 'member') {
            [$emptyIcon, $emptyTitle, $emptyDescription] = ['share', 'No offers', 'There are no document offers to display.'];
        } else {
            [$emptyIcon, $emptyTitle, $emptyDescription] = ['inbox', 'No requests or offers', 'Cross-committee requests and offers appear here as they are filed.'];
        }
      @endphp
      <x-ui.empty-state :icon="$emptyIcon" :title="$emptyTitle" :description="$emptyDescription" variant="section" size="sm">
        @if($hasFilters && !empty($resetUrl))
          <x-slot:action><a class="btn btn-outline" href="{{ $resetUrl }}">Clear filters</a></x-slot:action>
        @elseif($prefix === 'member' && $tab === 'outgoing')
          @can('createRequest', \App\Models\DocumentRequest::class)
            <x-slot:action><button type="button" class="btn btn-outline" data-open-modal="newRequestModal"><x-icon name="plus" />New request</button></x-slot:action>
          @endcan
        @elseif($prefix === 'member' && $tab === 'offers')
          @can('createOffer', \App\Models\DocumentRequest::class)
            <x-slot:action><a class="btn btn-outline" href="{{ route('member.documents') }}"><x-icon name="share" />New offer</a></x-slot:action>
          @endcan
        @endif
      </x-ui.empty-state>
    @endif
    <div class="document-list-footer">
      <p class="list-count" role="status">{{ $requests->total() }} {{ \Illuminate\Support\Str::plural('item', $requests->total()) }}</p>
    </div>
  </div>

  @foreach($requests as $req)
    @include('requests._overview', ['req' => $req, 'prefix' => $prefix, 'committeeAbbr' => $committeeAbbr])
  @endforeach
</section>
