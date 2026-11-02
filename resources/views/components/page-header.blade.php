@props(['title', 'subtitle' => null, 'crumbs' => [], 'plain' => false, 'cardClass' => null])
{{--
  Shared page header for admin/member pages. The `plain` prop opts into the
  unboxed layout; card remains the default for callers outside the redesign.
  Subtitles are available through the accessible information popover.
  Optional "actions" slot for header search and buttons.
--}}
<div class="{{ $plain ? 'page-head page-head-plain' : ($cardClass ?? 'card page-head-card') }}">
@unless($plain)<div class="page-head">@endunless
  <div>
    @if(count($crumbs) > 1)
      <nav class="crumbs" aria-label="Breadcrumb">
        @foreach($crumbs as $i => $crumb)
          @if($i > 0)<span class="crumb-sep" aria-hidden="true">/</span>@endif
          @if(!empty($crumb['url']) && $i < count($crumbs) - 1)
            <a href="{{ $crumb['url'] }}">{{ $crumb['label'] }}</a>
          @else
            <span @if($i === count($crumbs) - 1) aria-current="page" @endif>{{ $crumb['label'] }}</span>
          @endif
        @endforeach
      </nav>
    @endif
    <div class="page-title-row">
      <h1 class="page-title">{{ $title }}</h1>
    </div>
  </div>
  @if($subtitle || isset($info))
    <x-ui.info-popover :label="'About '.$title">
      @if($subtitle)<p>{{ $subtitle }}</p>@endif
      @isset($info)<div class="ui-info-extra">{{ $info }}</div>@endisset
    </x-ui.info-popover>
  @endif
  @isset($actions)
    <div class="page-head-actions">{{ $actions }}</div>
  @endisset
@unless($plain)</div>@endunless
</div>
