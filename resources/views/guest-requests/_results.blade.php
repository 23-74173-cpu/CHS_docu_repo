@php
  $contextFilters = collect([
      'Search' => request('q'),
      'Status' => request('status') ? ucfirst(str_replace('_', ' ', (string) request('status'))) : null,
      'From' => request('date_from'),
      'To' => request('date_to'),
  ])->filter(fn ($value): bool => $value !== null && $value !== '')->all();
@endphp
<section class="request-results is-card-view" id="guestRequestResults" data-list-view data-list-view-key="guest-requests" data-list-view-default="cards" tabindex="-1">
  <div class="document-list-shell">
    <div class="document-list-head">
      <p class="list-count" role="status">{{ $requests->total() }} {{ \Illuminate\Support\Str::plural('guest request', $requests->total()) }}</p>
      <div class="document-list-tools"><x-ui.list-view-toggle label="Guest request view" /></div>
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
          <thead><tr><th scope="col">Guest request</th><th scope="col">Committee</th><th scope="col">Submitted</th><th scope="col">Status</th><th scope="col"><span class="visually-hidden">Action</span></th></tr></thead>
          <tbody>
            @foreach($requests as $guest)
              <tr>
                <td data-label="Guest request"><span class="list-table-ref">{{ $guest->reference }}</span><span class="list-table-title"><button type="button" data-open-modal="guest-request-{{ $guest->id }}" aria-haspopup="dialog">{{ $guest->requester_name }}</button></span></td>
                <td data-label="Committee">{{ $committeeAbbr[$guest->committee_key] ?? strtoupper($guest->committee_key) }}</td>
                <td data-label="Submitted">{{ $guest->submitted_at->copy()->timezone('Asia/Manila')->format('M j, Y g:i A') }} PHT</td>
                <td data-label="Status"><x-ui.status-badge :status="$guest->status" /></td>
                <td class="list-table-actions" data-label="Action"><button type="button" class="btn btn-small btn-quiet" data-open-modal="guest-request-{{ $guest->id }}">Open</button></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      <div class="document-pagination">{{ $requests->links() }}</div>
    @else
      <x-ui.empty-state
        icon="inbox"
        title="No guest requests match these filters."
        description="Guest and CADS submissions appear here once the form is received."
        variant="section">
      </x-ui.empty-state>
    @endif
  </div>

  @foreach($requests as $guest)
    <x-modal id="guest-request-{{ $guest->id }}" :title="($guest->committee_key === 'cads' ? 'CADS tracking request ' : 'Guest request ').$guest->reference" size="large" panel-class="guest-request-modal">
      @include('guest-requests._details', ['guest' => $guest, 'approvers' => $approvers, 'documents' => $documents])
      <x-slot:footer><button type="button" class="btn btn-outline" data-close-modal>Close details</button></x-slot:footer>
    </x-modal>
  @endforeach
</section>
