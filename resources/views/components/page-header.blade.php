@props(['title', 'subtitle' => null, 'crumbs' => [], 'plain' => false, 'cardClass' => null])
{{--
  Shared page-header card for every admin/member page.
  Titles render inside the card; subtitles are available through the
  Information popover.
  The legacy `plain` prop is accepted for compatibility but no longer
  removes the card wrapper, keeping one header spec across modules.
  Optional "actions" slot for header search and buttons.
--}}
<div class="{{ $cardClass ?? 'card page-head-card' }}">
<div class="page-head">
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
</div>
</div>
