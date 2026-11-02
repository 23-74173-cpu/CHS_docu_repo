{{--
  Workflow status badge: icon plus text, never color alone.
  Props: status (document status string), showIcon (bool, default true).
--}}
@props(['status' => 'draft', 'showIcon' => true, 'label' => null])
@php
  $map = [
    'draft' => ['icon' => 'file', 'label' => 'Draft', 'class' => 'is-draft'],
    'submitted' => ['icon' => 'inbox', 'label' => 'Submitted', 'class' => 'is-neutral'],
    'unassigned' => ['icon' => 'user-x', 'label' => 'Unassigned', 'class' => 'is-neutral'],
    'cancelled' => ['icon' => 'x-circle', 'label' => 'Cancelled', 'class' => 'is-neutral'],
    'canceled' => ['icon' => 'x-circle', 'label' => 'Canceled', 'class' => 'is-neutral'],
    'pending_review' => ['icon' => 'clock', 'label' => 'Pending review', 'class' => 'is-pending'],
    'pending_approval' => ['icon' => 'timer', 'label' => 'Pending approval', 'class' => 'is-pending'],
    'pending' => ['icon' => 'clock', 'label' => 'Pending', 'class' => 'is-pending'],
    'awaiting_completion' => ['icon' => 'timer', 'label' => 'Awaiting completion', 'class' => 'is-pending'],
    'corrections_requested' => ['icon' => 'alert', 'label' => 'Corrections requested', 'class' => 'is-pending'],
    'in_review' => ['icon' => 'clock', 'label' => 'In review', 'class' => 'is-info'],
    'under_review' => ['icon' => 'clock', 'label' => 'Under review', 'class' => 'is-info'],
    'assigned' => ['icon' => 'profile', 'label' => 'Assigned', 'class' => 'is-info'],
    'revision_required' => ['icon' => 'alert', 'label' => 'Revision required', 'class' => 'is-revision'],
    'approved' => ['icon' => 'check-circle', 'label' => 'Approved', 'class' => 'is-approved'],
    'completed' => ['icon' => 'check-circle', 'label' => 'Completed', 'class' => 'is-success'],
    'fulfilled' => ['icon' => 'check-circle', 'label' => 'Fulfilled', 'class' => 'is-success'],
    'published' => ['icon' => 'check-circle', 'label' => 'Published', 'class' => 'is-success'],
    'declined' => ['icon' => 'x-circle', 'label' => 'Declined', 'class' => 'is-danger'],
    'rejected' => ['icon' => 'x-circle', 'label' => 'Rejected', 'class' => 'is-rejected'],
    'overdue' => ['icon' => 'alert', 'label' => 'Overdue', 'class' => 'is-danger'],
  ];
  $badge = $map[$status] ?? ['icon' => 'info', 'label' => ucfirst(str_replace('_', ' ', $status)), 'class' => 'is-neutral'];
@endphp
<span class="status-badge {{ $badge['class'] }}">@if($showIcon)<x-icon name="{{ $badge['icon'] }}" />@endif{{ $label ?? $badge['label'] }}</span>
