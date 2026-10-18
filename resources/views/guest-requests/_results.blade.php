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
      <div class="empty document-empty">
        <p><x-icon name="inbox" /></p>
        <p>No guest requests match these filters.</p>
        <p><a class="btn btn-quiet" href="{{ route('guest-requests.index') }}">Reset filters</a></p>
      </div>
    @endif
  </div>

  @foreach($requests as $guest)
    <x-modal id="guest-request-{{ $guest->id }}" :title="($guest->committee_key === 'cads' ? 'CADS tracking request ' : 'Guest request ').$guest->reference" wide="true" panel-class="guest-request-modal" footer-class="guest-request-modal-footer">
      @include('guest-requests._details', ['guest' => $guest, 'approvers' => $approvers, 'documents' => $documents])
      <x-slot:footer><button type="button" class="btn btn-outline" data-close-modal>Close details</button></x-slot:footer>
    </x-modal>
  @endforeach
</section>
