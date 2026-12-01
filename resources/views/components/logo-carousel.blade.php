{{--
  Hero logo carousel: one seal per slide, crossfade, and slide markers.
  Controlled by public/js/pages/logo-carousel.js, loaded via ui.js only
  when [data-logo-carousel] is present. First slide is active server-side
  so there is no flash of stacked slides; without JS the first slide shows
  and the rest reveal as a static grid (see the noscript style below).
  Future official logos render through x-ui.img (bare mode, fixed box, and
  the seal below as the error fallback) — no component changes needed.
--}}
@props(['slides' => []])
@php($slides = array_values(is_array($slides) ? $slides : []))
@if($slides !== [])
<section class="logo-carousel" data-logo-carousel aria-roledescription="carousel" aria-label="Student council and department logos">
  <div class="logo-track" data-logo-track>
    @foreach($slides as $i => $slide)
      <div class="logo-slide{{ $i === 0 ? ' is-active' : '' }}" data-logo-slide id="logo-slide-{{ $slide['id'] }}"
        role="group" aria-roledescription="slide" aria-label="{{ $i + 1 }} of {{ count($slides) }}"
        @if($i !== 0) aria-hidden="true" inert @endif>
        <div class="logo-stage">
          @if(!empty($slide['image']))
            <x-ui.img :src="$slide['image']" :alt="$slide['name'].' logo'" :width="640" :height="640" :bare="true">
              <x-slot:fallback>
                <x-logo-placeholder :number="$i + 1" />
              </x-slot:fallback>
            </x-ui.img>
          @else
            <x-logo-placeholder :number="$i + 1" />
          @endif
        </div>
        <p class="logo-name">{{ $slide['name'] }}</p>
      </div>
    @endforeach
  </div>
  @if(count($slides) > 1)
    <div class="logo-nav">
      <div class="logo-dots" role="group" aria-label="Choose slide">
        @foreach($slides as $i => $slide)
          <button type="button" class="logo-dot" data-logo-dot="{{ $i }}"
            aria-label="Show slide {{ $i + 1 }}: {{ $slide['name'] }}"
            @if($i === 0) aria-current="true" @endif></button>
        @endforeach
      </div>
      <button type="button" class="logo-autoplay-toggle" data-logo-toggle aria-label="Pause logo rotation">Pause</button>
    </div>
  @endif
</section>
<noscript><style>
  .logo-track{display:grid;grid-template-columns:repeat(auto-fill,minmax(8rem,1fr));gap:1rem}
  .logo-slide{grid-area:auto;opacity:1;visibility:visible}
  .logo-stage{aspect-ratio:1/1}
  .logo-nav{display:none}
</style></noscript>
@endif
