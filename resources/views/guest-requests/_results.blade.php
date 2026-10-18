<section class="request-results" id="guestRequestResults" tabindex="-1">
  <div class="document-list-shell">
    <div class="document-list-head">
      <p class="list-count" role="status">{{ $requests->total() }} {{ \Illuminate\Support\Str::plural('guest request', $requests->total()) }}</p>
    </div>

    @if($requests->count())
      <div class="document-list" data-guest-request-grid>
        @foreach($requests as $guest)
          @include('guest-requests._card', [
            'guest' => $guest,
            'committeeAbbr' => $committeeAbbr,
          ])
        @endforeach
      </div>
      <div class="document-pagination">{{ $requests->links() }}</div>
    @else
      <x-ui.empty-state
        icon="inbox"
        title="No guest requests match these filters."
        description="Guest and CADS submissions appear here once the form is received."
        variant="section">
        <x-slot:action><a class="btn btn-quiet" href="{{ route('guest-requests.index') }}">Reset filters</a></x-slot:action>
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
