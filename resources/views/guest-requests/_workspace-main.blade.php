@php
  $isCads = $guest->committee_key === 'cads';
  $cads = $isCads ? $guest->cadsFields() : [];
  $documentUrl = $isCads ? $guest->safeCadsDocumentUrl() : null;
@endphp
<section class="request-workspace-panel" aria-labelledby="guest-overview-heading">
  <div class="request-workspace-section-heading"><div><p class="request-workspace-eyebrow">At a glance</p><h2 id="guest-overview-heading">Request overview</h2></div></div>
  <dl class="request-workspace-facts">
    <div><dt>Reference</dt><dd><x-ui.copy-reference :value="$guest->reference" label="request reference" /></dd></div>
    <div><dt>Requester</dt><dd>{{ $guest->requester_name }}</dd></div>
    <div><dt>Email</dt><dd>{{ $guest->requester_email }}</dd></div>
    <div><dt>Committee</dt><dd>{{ $committeeAbbr[$guest->committee_key] ?? strtoupper($guest->committee_key) }}</dd></div>
    <div><dt>Submitted</dt><dd><time datetime="{{ $guest->submitted_at->toIso8601String() }}">{{ $guest->submitted_at->copy()->timezone('Asia/Manila')->format('M j, Y g:i A') }} PHT</time></dd></div>
    <div><dt>Eligibility</dt><dd>{{ ['verified' => 'Verified council member', 'officer_confirmed' => 'Officer confirmed'][$guest->eligibility_status] ?? 'Unverified' }}</dd></div>
    @if($guest->tracking_number)<div><dt>Tracking number</dt><dd><x-ui.copy-reference :value="$guest->tracking_number" label="tracking number" /></dd></div>@endif
    @if($guest->fulfilled_at)<div><dt>Receipt confirmed</dt><dd>{{ $guest->fulfilled_at->copy()->timezone('Asia/Manila')->format('M j, Y g:i A') }} PHT</dd></div>@endif
  </dl>
  <div class="request-workspace-description">
    <h3>{{ $isCads ? 'Tracking request' : 'Request details' }}</h3>
    @if($isCads)
      <dl class="request-workspace-facts">
        <div><dt>Position category</dt><dd>{{ $cads['position_category'] ?? 'Not provided' }}</dd></div>
        <div><dt>Specified position</dt><dd>{{ $cads['specified_position'] ?? 'Not provided' }}</dd></div>
        <div><dt>Document type(s)</dt><dd>{{ is_array($cads['document_types'] ?? null) ? implode(', ', $cads['document_types']) : ($cads['document_types'] ?? 'Not provided') }}</dd></div>
        <div><dt>Project title</dt><dd>{{ $cads['project_title'] ?? 'Not provided' }}</dd></div>
        <div><dt>Finalization status</dt><dd>{{ $cads['finalization_status'] ?? 'Not provided' }}</dd></div>
        <div><dt>Document link</dt><dd>@if($documentUrl)<a href="{{ $documentUrl }}" target="_blank" rel="noopener noreferrer">Open Document</a>@else<span class="muted">No safe document link was imported.</span>@endif</dd></div>
      </dl>
      @if($guest->tracking_number)
        <p>Assigned by {{ $guest->trackingAssignee?->name ?? 'Former officer' }}@if($guest->tracking_assigned_at) · {{ $guest->tracking_assigned_at->copy()->timezone('Asia/Manila')->format('M j, Y g:i A') }} PHT @endif</p>
        @if($guest->tracking_assignment_note)<p><strong>Secretariat note:</strong> {{ $guest->tracking_assignment_note }}</p>@endif
      @endif
      @if($guest->cadsAnswers())
        <details class="guest-cads-answers"><summary>Show imported answers</summary>
          <dl class="request-workspace-facts">
            @foreach($guest->cadsAnswers() as $answerLabel => $answerValues)
              @php($answerValues = is_array($answerValues) ? $answerValues : [$answerValues])
              <div><dt>{{ $answerLabel }}</dt><dd>{{ implode(', ', $answerValues) ?: 'No answer' }}</dd></div>
            @endforeach
          </dl>
        </details>
      @endif
    @else
      <dl class="request-workspace-facts"><div><dt>Request type</dt><dd>{{ $guest->request_type }}</dd></div><div><dt>Details</dt><dd>{{ $guest->details }}</dd></div></dl>
    @endif
  </div>
  <p class="request-workspace-note">Approval, email delivery, download, and guest-confirmed receipt are separate events. This is a private status snapshot, not proof of delivery or receipt.</p>
  <div class="request-workspace-print-summary" id="guest-{{ $guest->id }}-print-summary">
    <h3>CHS SC UIM — {{ $guest->fulfilled_at ? 'Recorded receipt' : 'Tracking summary' }}</h3>
    <p>{{ $guest->reference }} · {{ $guest->lifecycleLabel() }} · {{ $guest->requester_name }}</p>
  </div>
  <button type="button" class="btn btn-small btn-outline" data-print-target="guest-{{ $guest->id }}-print-summary">{{ $guest->fulfilled_at ? 'Print recorded receipt' : 'Print tracking summary' }}</button>
</section>

<section class="request-workspace-panel" aria-labelledby="guest-files-heading">
  <div class="request-workspace-section-heading"><div><p class="request-workspace-eyebrow">Attachments</p><h2 id="guest-files-heading">Submitted files</h2></div></div>
  @forelse($guest->attachments as $attachment)
    <div class="request-workspace-file-row">
      <span>{{ $attachment->name }}</span>
      @if($attachment->status === 'available')<a class="btn btn-small btn-outline" href="{{ route('guest-requests.attachment', [$guest, $attachment]) }}">Download private attachment</a>@else<span class="muted">Attachment unavailable</span>@endif
    </div>
  @empty
    <x-ui.empty-state icon="file" title="No attachments were submitted with this request." variant="section" size="sm" />
  @endforelse
</section>

<section class="request-workspace-panel" aria-labelledby="guest-history-heading">
  <div class="request-workspace-section-heading"><div><p class="request-workspace-eyebrow">Record</p><h2 id="guest-history-heading">Activity history</h2></div></div>
  <ol class="request-workspace-history">
    @forelse($guest->activities as $activity)
      <x-ui.history-entry :title="ucfirst(str_replace('_', ' ', $activity->action))" :time="$activity->created_at->copy()->timezone('Asia/Manila')->format('M j, Y g:i A').' PHT'" :actor="$activity->actor?->name ?? 'Google Forms import'" :state="$activity->from_status.' → '.$activity->to_status" :note="$activity->notes" />
    @empty
      <li><x-ui.empty-state icon="inbox" title="No activity recorded yet." variant="section" size="sm" /></li>
    @endforelse
  </ol>
</section>
