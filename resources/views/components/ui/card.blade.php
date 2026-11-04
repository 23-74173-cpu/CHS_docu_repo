{{--
  Shared section card: one border, radius, padding, and spacing spec.
  Props: kicker, title, subtitle, info (plain-text explanation), actions slot,
  help slot, body slot. Info/help render behind the shared info button.
--}}
@props(['kicker' => null, 'title' => null, 'subtitle' => null, 'info' => null])
<section class="card ui-card" {{ $attributes }}>
  @if($kicker || $title || $subtitle || isset($actions) || $info || isset($help))
    <div class="card-header" @if($info || isset($help)) data-card-help @endif>
      <div>
        @if($kicker)<span class="section-kicker">{{ $kicker }}</span>@endif
        @if($title)<h2 style="margin:0">{{ $title }}</h2>@endif
        @if($subtitle)<p class="muted" style="margin:.35rem 0 0">{{ $subtitle }}</p>@endif
      </div>
      @if($info || isset($help))
        <x-ui.info-popover :label="'About '.($title ?: 'this section')">
          @if($info)<p>{{ $info }}</p>@endif
          {{ $help ?? '' }}
        </x-ui.info-popover>
      @endif
      @isset($actions)<div class="ui-toolbar">{{ $actions }}</div>@endisset
    </div>
  @endif
  {{ $slot }}
</section>
