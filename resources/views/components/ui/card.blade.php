{{--
  Shared section card: one border, radius, padding, and spacing spec.
  Props: kicker, title, subtitle, actions slot, body slot.
--}}
@props(['kicker' => null, 'title' => null, 'subtitle' => null])
<section class="card ui-card" {{ $attributes }}>
  @if($kicker || $title || $subtitle || isset($actions))
    <div class="card-header">
      <div>
        @if($kicker)<span class="section-kicker">{{ $kicker }}</span>@endif
        @if($title)<h2 style="margin:0">{{ $title }}</h2>@endif
        @if($subtitle)<p class="muted" style="margin:.35rem 0 0">{{ $subtitle }}</p>@endif
      </div>
      @isset($actions)
        <div class="ui-toolbar">{{ $actions }}</div>
      @endisset
    </div>
  @endif
  {{ $slot }}
</section>
