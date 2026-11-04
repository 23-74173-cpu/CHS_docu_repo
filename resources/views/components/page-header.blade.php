@props(['title', 'subtitle' => null, 'crumbs' => [], 'icon' => null, 'plain' => true, 'cardClass' => null])
@php
  $v26Header = !request()->routeIs('member.documents*', 'member.folders*', 'admin.documents*', 'admin.folders*');
@endphp
{{--
  Simplified portal card: title, subtitle and optional info, without breadcrumbs
  or decorative icons. Legacy props remain accepted for caller compatibility;
  Documents retains its existing header. Actions stay outside the portal card.
--}}
@if($v26Header)
<header {{ $attributes->class(['page-head', 'page-head-editorial']) }}>
  <div class="editorial-header-copy">
    <h1 class="page-title">{{ $title }}</h1>
    @if($subtitle)<p class="page-subtitle">{{ $subtitle }}</p>@endif
  </div>
  @if($subtitle || isset($info))
    <x-ui.info-popover :label="'About '.$title">
      @if($subtitle)<p>{{ $subtitle }}</p>@endif
      @isset($info)<div class="ui-info-extra">{{ $info }}</div>@endisset
    </x-ui.info-popover>
  @endif
</header>
@isset($actions)
  <div class="page-header-actions">{{ $actions }}</div>
@endisset
@else
<div class="{{ $plain ? 'page-head page-head-plain' : ($cardClass ?? 'card page-head-card') }}">
@unless($plain)<div class="page-head">@endunless
  <div class="page-head-copy">
    @if($v26Header)<span class="page-heading-symbol" aria-hidden="true"><x-icon name="dashboard" /></span><div class="page-heading-text">@endif
    @if(count($crumbs) > 1 && ($crumbs[0]['label'] ?? '') !== 'Dashboard')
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
    @if($v26Header && $subtitle)<p class="page-subtitle">{{ $subtitle }}</p>@endif
    @if($v26Header)</div>@endif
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
@endif
