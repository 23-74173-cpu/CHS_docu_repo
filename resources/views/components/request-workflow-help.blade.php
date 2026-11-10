{{-- Request-type orientation behind an info button (shown on request pages).
     Optional slot: page-specific background shown before the request types. --}}
@props(['label' => 'About request types'])
<div class="request-workflow-help">
  <x-ui.info-popover :label="$label">
    @if(trim($slot) !== '')
      <div class="request-workflow-help-page">{{ $slot }}</div>
    @endif
    <p>Document requests ask another committee for private document access or offer documents to them.</p>
    <p>Committee requests handle funds, assistance and approval tracking.</p>
    @can('viewAny', \App\Models\GuestRequest::class)
      <p>Guest requests handle external form submissions and separate recipient confirmation.</p>
    @endcan
  </x-ui.info-popover>
</div>
