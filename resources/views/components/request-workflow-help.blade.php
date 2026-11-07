@push('quick-actions')
  <button type="button" class="qa-item" data-qa-info-title="Document requests" data-qa-info-message="Ask another committee for private document access, or offer documents to them."><x-icon name="info" /><span>Document requests info</span></button>
  <button type="button" class="qa-item" data-qa-info-title="Committee requests" data-qa-info-message="Handle funds, assistance, and approval tracking."><x-icon name="info" /><span>Committee requests info</span></button>
  @can('viewAny', \App\Models\GuestRequest::class)
    <button type="button" class="qa-item" data-qa-info-title="Guest requests" data-qa-info-message="Handle external form submissions and separate recipient confirmation."><x-icon name="info" /><span>Guest requests info</span></button>
  @endcan
@endpush
