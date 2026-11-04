@php
  $abbr = $committeeAbbr[$guest->committee_key] ?? strtoupper($guest->committee_key);
  $modalId = 'guest-request-'.$guest->id;
  $eligibility = [
    'verified' => 'Verified council member',
    'officer_confirmed' => 'Officer confirmed',
  ][$guest->eligibility_status] ?? 'Unverified';
  $attachmentCount = $guest->attachments->count();
  $attachmentLabel = $attachmentCount ? $attachmentCount.' '.\Illuminate\Support\Str::plural('attachment', $attachmentCount) : 'No attachments';
@endphp
<article class="document-card guest-request-card request-workspace-card request-structured-card request-structured-card-legacy" aria-labelledby="{{ $modalId }}-card-title">
  <header class="request-card-header">
    <div class="request-card-type"><span class="request-type-icon" aria-hidden="true"><x-icon name="inbox" /></span>Legacy request</div>
    <div class="request-row-state">
      <span class="cr-reference cr-token">{{ $guest->reference }}</span>
      <x-ui.status-badge :status="$guest->status" />
    </div>
  </header>

  <div class="request-row-main">
    <h2 class="document-title request-card-title" id="{{ $modalId }}-card-title">{{ $guest->request_type }}</h2>

  <dl class="document-meta request-row-meta">
    <div><dt>Requester</dt><dd>{{ $guest->requester_name }}</dd></div>
    <div>
      <dt>Email</dt>
      <dd><span class="cr-subtext">{!! str_replace(['@', '.'], ['@<wbr>', '.<wbr>'], e($guest->requester_email)) !!}</span></dd>
    </div>
    <div><dt>Submitted</dt><dd><time datetime="{{ $guest->submitted_at->toIso8601String() }}">{{ $guest->submitted_at->copy()->timezone('Asia/Manila')->format('M j, Y g:i A') }} PHT</time></dd></div>
    <div><dt>Committee</dt><dd>{{ $abbr }}</dd></div>
    <div><dt>Attachments</dt><dd>{{ $attachmentLabel }}</dd></div>
    @if($guest->tracking_number)<div><dt>Tracking number</dt><dd class="cr-token">{{ $guest->tracking_number }}</dd></div>@endif
  </dl>
  </div>

  <footer class="request-card-footer">
    <span class="request-card-note">Eligibility: {{ $eligibility }}</span>
    <x-ui.button size="sm" class="request-card-detail" data-open-modal="{{ $modalId }}" aria-haspopup="dialog" aria-label="Review details for {{ $guest->reference }}">Review details<x-icon name="chevron-right" /></x-ui.button>
  </footer>
</article>
