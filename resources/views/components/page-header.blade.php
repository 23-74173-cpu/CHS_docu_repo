@props(['title', 'subtitle' => null, 'crumbs' => [], 'plain' => false, 'cardClass' => null])
{{--
  Shared page-header card for every admin/member page.
  Titles and subtitles always render inside the card container.
  The legacy `plain` prop is accepted for compatibility but no longer
  removes the card wrapper, keeping one header spec across modules.
  Optional "actions" slot for header buttons.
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
    <h1 class="page-title">{{ $title }}</h1>
    @if($subtitle)<p class="muted page-subtitle">{{ $subtitle }}</p>@endif
  </div>
  @isset($actions)
    <div class="page-head-actions ui-toolbar">{{ $actions }}</div>
  @endisset
</div>
</div>
