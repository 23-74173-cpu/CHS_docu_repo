@props(['title', 'subtitle' => null, 'crumbs' => [], 'plain' => false])
{{--
  Consistent page heading for every admin/member page.
  $crumbs: [['label' => 'Committees', 'url' => '…'], …] — shown only when depth > 1.
  Optional "actions" slot for header buttons.
  plain=true renders without the card wrapper (used on wide listing pages).
--}}
@if($plain)
<div class="page-head">
  <div>
    <h1 class="page-title">{{ $title }}</h1>
    @if($subtitle)<p class="muted page-subtitle">{{ $subtitle }}</p>@endif
  </div>
  @isset($actions)
    <div class="page-head-actions actions" style="margin-top:0">{{ $actions }}</div>
  @endisset
</div>
@else
<div class="card page-head-card">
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
    <div class="page-head-actions actions" style="margin-top:0">{{ $actions }}</div>
  @endisset
</div>
</div>
@endif
