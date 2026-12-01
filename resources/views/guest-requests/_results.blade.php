@php
  $contextFilters = collect([
      'Search' => request('q'),
      'Status' => request('status') ? ucfirst(str_replace('_', ' ', (string) request('status'))) : null,
      'From' => request('date_from'),
      'To' => request('date_to'),
  ])->filter(fn ($value): bool => $value !== null && $value !== '')->all();
  $hasFilters = $contextFilters !== [];
@endphp
<section class="request-results is-card-view" id="guestRequestResults" data-list-view data-list-view-key="guest-requests" data-list-view-default="cards" tabindex="-1">
  <div class="document-list-shell">
    <div class="document-list-head">
    </div>
    <x-ui.list-context :filters="$contextFilters" />

    @if($requests->count())
      <div class="document-list" data-guest-request-grid>
        @foreach($requests as $guest)
          @include('guest-requests._card', [
            'guest' => $guest,
            'committeeAbbr' => $committeeAbbr,
          ])
        @endforeach
      </div>
      <div class="list-table-wrap">
        <table class="list-table">
          <thead><tr><th scope="col">Legacy request</th><th scope="col">Committee</th><th scope="col">Submitted</th><th scope="col">Status</th><th scope="col"><span class="visually-hidden">Action</span></th></tr></thead>
          <tbody>
            @foreach($requests as $guest)
              <tr>
                <td data-label="Legacy request"><span class="list-table-ref">{{ $guest->reference }}</span><span class="list-table-title"><a href="{{ route('guest-requests.show', $guest) }}">{{ $guest->requester_name }}</a></span></td>
                <td data-label="Committee">{{ $committeeAbbr[$guest->committee_key] ?? strtoupper($guest->committee_key) }}</td>
                <td data-label="Submitted">{{ $guest->submitted_at->copy()->timezone('Asia/Manila')->format('M j, Y g:i A') }} PHT</td>
                <td data-label="Status"><x-ui.status-badge :status="$guest->status" /></td>
                <td class="list-table-actions" data-label="Action"><a class="btn btn-small btn-quiet" href="{{ route('guest-requests.show', $guest) }}">View details</a></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      <div class="document-pagination">{{ $requests->links() }}</div>
    @else
      <x-ui.empty-state
        :icon="$hasFilters ? 'search' : 'inbox'"
        :title="$hasFilters ? 'No guest requests match these filters.' : 'No guest requests yet.'"
        :description="$hasFilters ? 'Try adjusting your search or clearing your filters.' : 'Guest and CADS submissions appear here once the form is received.'"
        variant="section">
        @if($hasFilters)
          <x-slot:action><a class="btn btn-outline" href="{{ route('guest-requests.index') }}">Clear filters</a></x-slot:action>
        @endif
      </x-ui.empty-state>
    @endif
    <div class="document-list-footer">
      <p class="list-count" role="status">{{ $requests->total() }} {{ \Illuminate\Support\Str::plural('legacy request', $requests->total()) }}</p>
    </div>
  </div>

  @foreach($requests as $guest)
    @include('guest-requests._overview', ['guest' => $guest, 'committeeAbbr' => $committeeAbbr])
  @endforeach
</section>
