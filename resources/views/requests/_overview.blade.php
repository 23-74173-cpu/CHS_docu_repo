@php
  $overviewId = 'reqModal-'.$req->id;
  $direction = ($committeeAbbr[$req->from_committee_key] ?? strtoupper($req->from_committee_key))
      .' → '.($committeeAbbr[$req->to_committee_key] ?? strtoupper($req->to_committee_key));
  $detailQuery = collect(request()->query())->except('page')->all();
  if (request()->routeIs('member.my-requests')) $detailQuery['origin'] = 'my-requests';
  $detailsUrl = route($prefix.'.requests.show', $req);
  if ($detailQuery !== []) $detailsUrl .= '?'.http_build_query($detailQuery);
@endphp
@can('view', $req)
<x-request.overview
  :id="$overviewId"
  :title="$req->subject"
  :reference="'DR-'.$req->id"
  :status="$req->status"
  :status-label="$req->lifecycleLabel()"
  :requester="$req->creator?->name ?? 'Former member'"
  :submitted="$req->created_at->format('M j, Y')"
  :details-url="$detailsUrl"
  :description="$req->purpose"
  :eyebrow="$req->isOffer() ? 'Document offer' : 'Document request'"
  :facts="array_filter([
      'Direction' => $direction,
      'Reference' => $req->reference_no,
      'Requested item' => $req->isOffer() ? null : $req->requestedItemLabel(),
      'Due date' => $req->due_at?->timezone('Asia/Manila')->format('M j, Y').' PHT',
  ], fn ($value) => $value !== null && $value !== '')" />
@endcan
