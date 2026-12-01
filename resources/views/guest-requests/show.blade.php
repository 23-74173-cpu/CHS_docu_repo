@extends(auth()->user()->isAdmin() ? 'layouts.admin' : 'layouts.member')

@section('title', 'Legacy request '.$guest->reference)

@section('content')
@php
  $isCads = $guest->committee_key === 'cads';
  $reviewCurrent = in_array($guest->status, ['pending_review', 'corrections_requested'], true);
  $approvalCurrent = $guest->status === 'pending_approval';
  $decisionRecorded = in_array($guest->status, ['approved', 'rejected'], true);
  $deliveryLabel = $isCads ? 'Tracking' : 'Delivery';
  $deliveryStarted = $isCads ? $guest->tracking_number !== null : $guest->delivered_at !== null;
  $nextState = $guest->fulfilled_at ? 'done' : (($guest->status === 'approved' && $deliveryStarted) ? 'current' : 'pending');
  $receiptState = $guest->fulfilled_at ? 'done' : ($deliveryStarted ? 'current' : 'pending');
  $steps = [
      ['label' => 'Submitted', 'detail' => $guest->submitted_at->copy()->timezone('Asia/Manila')->format('M j, Y'), 'state' => 'done'],
      ['label' => 'Review', 'detail' => $reviewCurrent ? 'Review in progress' : ($guest->status === 'pending_review' ? 'Awaiting review' : 'Review stage passed'), 'state' => $reviewCurrent ? 'current' : 'done'],
      ['label' => 'Decision', 'detail' => $approvalCurrent ? 'Awaiting approval' : ($decisionRecorded ? ucfirst($guest->status) : 'Not reached'), 'state' => $approvalCurrent ? 'current' : ($decisionRecorded ? 'done' : 'pending')],
      ['label' => $deliveryLabel, 'detail' => $deliveryStarted ? ($isCads ? 'Tracking assigned' : 'Delivery recorded') : ($guest->status === 'approved' ? 'Next step' : 'Not reached'), 'state' => $nextState],
      ['label' => 'Receipt', 'detail' => $guest->fulfilled_at ? 'Confirmed' : ($deliveryStarted ? 'Awaiting guest confirmation' : 'Not reached'), 'state' => $receiptState],
  ];
  $backUrl = route('guest-requests.index', request()->query());
@endphp
<div class="request-workspace-page guest-request-workspace">
  <div class="request-workspace-heading">
    <x-page-header title="{{ $guest->request_type }}" subtitle="Legacy request · {{ $guest->reference }} · {{ $guest->requester_name }}">
      <x-slot:titleAside><x-ui.status-badge :status="$guest->status" :label="$guest->lifecycleLabel()" /></x-slot:titleAside>
      <x-slot:actions><a class="btn btn-small btn-quiet" href="{{ $backUrl }}"><x-icon name="chevron-left" /> Back to Legacy Requests</a></x-slot:actions>
    </x-page-header>
  </div>
  <x-request.progress label="Guest request progress" :steps="$steps" />
  <div class="request-workspace-layout">
    <main class="request-workspace-main" data-convenience-form>
      @include('guest-requests._workspace-main', ['guest' => $guest, 'committeeAbbr' => $committeeAbbr])
    </main>
    <aside class="request-workspace-sidebar" aria-label="Guest request workflow actions">
      <section class="request-workspace-panel request-workspace-actions-panel" aria-labelledby="guest-actions-heading">
        <p class="request-workspace-eyebrow">Current status</p>
        <h2 id="guest-actions-heading">{{ $guest->lifecycleLabel() }}</h2>
        <p class="request-workspace-note">Delivery, private download access, and guest-confirmed receipt are separately recorded.</p>
        @include('guest-requests._workspace-actions', ['guest' => $guest, 'approvers' => $approvers, 'documents' => $documents, 'reviewers' => $reviewers])
      </section>
    </aside>
  </div>
</div>
@endsection
