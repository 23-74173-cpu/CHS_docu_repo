@php
  $guestSummary = $guest->committee_key === 'cads'
      ? ($guest->cadsFields()['project_title'] ?? $guest->request_type)
      : $guest->details;
  $detailQuery = collect(request()->query())->except('page')->all();
  $detailsUrl = route('guest-requests.show', $guest);
  if ($detailQuery !== []) $detailsUrl .= '?'.http_build_query($detailQuery);
@endphp
<x-request.overview
  :id="'guest-request-'.$guest->id"
  :title="$guest->request_type"
  :reference="$guest->reference"
  :status="$guest->status"
  :status-label="$guest->lifecycleLabel()"
  :requester="$guest->requester_name"
  :submitted="$guest->submitted_at->copy()->timezone('Asia/Manila')->format('M j, Y g:i A').' PHT'"
  submitted-label="Submitted"
  :details-url="$detailsUrl"
  :description="$guestSummary"
  eyebrow="Legacy request"
  :facts="array_filter([
      'Committee' => $committeeAbbr[$guest->committee_key] ?? strtoupper($guest->committee_key),
      'Tracking number' => $guest->tracking_number,
      'Attachments' => $guest->attachments->count().' '.\Illuminate\Support\Str::plural('attachment', $guest->attachments->count()),
  ], fn ($value) => $value !== null && $value !== '')" />
