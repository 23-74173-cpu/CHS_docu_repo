{{--
  Connected tab panel: one panel per tab. Hidden panels use [hidden] (never
  removed) so unsaved form input survives tab switches. Panels wrap content
  with the shared card gap — no touching edges, no overflow, no shift.
--}}
@props(['hidden' => false])
<section class="ui-connected__panel" role="tabpanel" @if($hidden) hidden @endif {{ $attributes }}>
  {{ $slot }}
</section>
