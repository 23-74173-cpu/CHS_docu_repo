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
<article class="document-card guest-request-card">
  <div class="document-file" aria-hidden="true">
    <x-icon name="inbox" />
    <span>{{ $abbr }}</span>
  </div>

  <div class="document-summary">
    <p class="cr-reference">{{ $guest->reference }}@if($guest->tracking_number) · {{ $guest->tracking_number }}@endif</p>
    <h2 class="document-title">{{ $guest->requester_name }}</h2>
    @if($guest->details)
      <p class="document-description">{{ \Illuminate\Support\Str::limit($guest->details, 120) }}</p>
    @endif
    <div class="document-labels">
      <span class="document-committee">{{ $abbr }}</span>
      <x-ui.status-badge :status="$guest->status" />
      <span class="document-status">{{ $guest->lifecycleLabel() }}</span>
      <span class="document-status">{{ $guest->request_type }}</span>
      <span class="document-status">{{ $eligibility }}</span>
      <span class="document-status">{{ $guest->source }}</span>
    </div>
  </div>

  <dl class="document-meta">
    <div>
      <dt>Requester</dt>
      <dd>
        <span>{{ $guest->requester_name }}</span>
        <span class="cr-subtext">{!! str_replace(['@', '.'], ['@<wbr>', '.<wbr>'], e($guest->requester_email)) !!}</span>
      </dd>
    </div>
    <div><dt>Submitted</dt><dd><time datetime="{{ $guest->submitted_at->toIso8601String() }}">{{ $guest->submitted_at->copy()->timezone('Asia/Manila')->format('M j, Y g:i A') }} PHT</time></dd></div>
    <div><dt>Attachments</dt><dd>{{ $attachmentLabel }}</dd></div>
  </dl>

  <div class="document-actions">
    <button type="button" class="btn btn-small btn-primary" data-open-modal="{{ $modalId }}" aria-haspopup="dialog" aria-label="Review details and history for {{ $guest->reference }}"><x-icon name="preview" />Review details and history</button>
  </div>
</article>
