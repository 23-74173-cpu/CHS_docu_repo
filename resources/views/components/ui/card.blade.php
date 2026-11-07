{{--
  Shared section card: one border, radius, padding, and spacing spec.
  Props: kicker, title, subtitle, info (plain-text explanation), actions slot,
  help slot and body slot. Info/help render inline under the title.
--}}
@props(['kicker' => null, 'title' => null, 'subtitle' => null, 'info' => null])
<section class="card ui-card" {{ $attributes }}>
  @if($kicker || $title || $subtitle || isset($actions) || $info || isset($help))
    <div class="card-header" @if($info || isset($help)) data-card-help @endif>
      <div class="card-header-copy">
        @if($kicker)<span class="section-kicker">{{ $kicker }}</span>@endif
        @if($title)<h2 style="margin:0">{{ $title }}</h2>@endif
        @if($subtitle)<p class="muted" style="margin:.35rem 0 0">{{ $subtitle }}</p>@endif
        @if($info || isset($help))
          <div class="card-header-help" role="note">
            @if($info)<p>{{ $info }}</p>@endif
            {{ $help ?? '' }}
          </div>
        @endif
      </div>
      @isset($actions)<div class="ui-toolbar">{{ $actions }}</div>@endisset
    </div>
  @endif
  {{ $slot }}
</section>
