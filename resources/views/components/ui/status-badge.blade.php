{{--
  Workflow status badge: icon plus text, never color alone.
  Props: status (document status string), showIcon (bool, default true).
--}}
@props(['status' => 'draft', 'showIcon' => true, 'label' => null])
@php
  $map = [
    'draft' => ['icon' => 'file', 'label' => 'Draft', 'class' => 'is-draft'],
    'pending_review' => ['icon' => 'clock', 'label' => 'Pending review', 'class' => 'is-pending'],
    'pending_approval' => ['icon' => 'timer', 'label' => 'Pending approval', 'class' => 'is-pending'],
    'revision_required' => ['icon' => 'alert', 'label' => 'Revision required', 'class' => 'is-revision'],
    'approved' => ['icon' => 'check-circle', 'label' => 'Approved', 'class' => 'is-approved'],
    'rejected' => ['icon' => 'x-circle', 'label' => 'Rejected', 'class' => 'is-rejected'],
  ];
  $badge = $map[$status] ?? ['icon' => 'info', 'label' => ucfirst(str_replace('_', ' ', $status)), 'class' => 'is-draft'];
@endphp
<span class="status-badge {{ $badge['class'] }}">@if($showIcon)<x-icon name="{{ $badge['icon'] }}" />@endif{{ $label ?? $badge['label'] }}</span>
