@can('view', $req)
@php
  $overviewId = 'committee-request-'.$prefix.'-'.$req->id;
  $overviewStatus = $req->isPending() ? $req->stageLabel() : ($req->completed_at ? 'Completed' : ucfirst($req->status));
  $overviewSummary = $req->payload['description'] ?? $req->payload['details'] ?? $req->payload['project_title'] ?? null;
  $overviewSummary = is_string($overviewSummary) ? \Illuminate\Support\Str::limit($overviewSummary, 240) : null;
@endphp
<x-request.overview
  :id="$overviewId"
  :title="$req->subject"
  :reference="$req->reference()"
  :status="$req->status"
  :status-label="$overviewStatus"
  :requester="$req->creator?->name ?? $req->requester_name ?? 'Former member'"
  :submitted="$req->created_at->timezone('Asia/Manila')->format('M j, Y · g:i A').' PHT'"
  :submitted-label="$req->isInStage(\App\Models\CommitteeRequest::STAGE_DRAFT) ? 'Draft saved' : 'Submitted'"
  :details-url="route($prefix.'.committee-requests.show', $req)"
  :description="$overviewSummary"
  :facts="[
      'Committee' => \App\Services\CommitteeRegistry::abbr($req->committee_key),
      'Request type' => ucfirst($req->kind),
      'Workflow' => $overviewStatus,
  ]"
  eyebrow="Committee request" />
@endcan
