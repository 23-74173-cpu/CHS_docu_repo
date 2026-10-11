@extends('layouts.admin')

@section('title', 'Site content')

@section('content')
<x-page-header title="Site content" subtitle="Shape the public site without changing it live. Save a draft, preview it, then publish when it is ready.">
  <x-slot:actions>
    <a class="btn btn-quiet" href="{{ route('admin.preview') }}"><x-icon name="preview" />Preview draft</a>
  </x-slot:actions>
</x-page-header>

<nav class="cms-nav" aria-label="Content sections">
  <a href="#cms-site">Site content</a>
  <a href="#cms-leadership">Leadership</a>
  <a href="#cms-branding">Logos &amp; branding</a>
</nav>

<form method="POST" action="{{ route('admin.content.update') }}"
  data-confirm
  data-confirm-title="Save site content?"
  data-confirm-message="Changes stay in the draft. The live site updates only after Publish."
  data-confirm-action="Save draft"
  data-confirm-variant="default">
  @csrf
  @method('PUT')

  <div class="card" id="cms-site">
    <h2 style="margin-top:0">Council and hero</h2>
    <div class="grid2">
      <div class="field">
        <label for="c-short">Short name</label>
        <input id="c-short" type="text" name="council[shortName]" value="{{ old('council.shortName', $council['shortName'] ?? '') }}" required maxlength="60" />
      </div>
      <div class="field">
        <label for="c-email">Contact email</label>
        <input id="c-email" type="email" name="council[email]" value="{{ old('council.email', $council['email'] ?? '') }}" required maxlength="255" />
      </div>
    </div>
    <div class="field">
      <label for="c-welcome">Welcome line (hero eyebrow)</label>
      <input id="c-welcome" type="text" name="council[welcome]" value="{{ old('council.welcome', $council['welcome'] ?? '') }}" required maxlength="255" />
    </div>
    <div class="grid2">
      <div class="field">
        <label for="c-title">Hero heading</label>
        <input id="c-title" type="text" name="council[title]" value="{{ old('council.title', $council['title'] ?? '') }}" required maxlength="120" />
      </div>
      <div class="field">
        <label for="c-tagline">Motto line</label>
        <input id="c-tagline" type="text" name="council[tagline]" value="{{ old('council.tagline', $council['tagline'] ?? '') }}" required maxlength="120" />
      </div>
    </div>
    <div class="field">
      <label for="c-address">Address line (footer)</label>
      <input id="c-address" type="text" name="council[address]" value="{{ old('council.address', $council['address'] ?? '') }}" required maxlength="255" />
    </div>
  </div>

  <div class="card" id="cms-leadership">
    <h2 style="margin-top:0">Leadership</h2>
    <p class="muted">One tab per leader. Details and portrait save together; switching tabs never loses unsaved changes.</p>
    <div class="member-tabs" role="tablist" aria-label="Leaders" data-member-tabs aria-controls="leader-panels">
      @foreach(($leaders ?? []) as $i => $leader)
        <button type="button" class="member-tab" role="tab" data-member-tab="leader-{{ $i }}" aria-selected="false" tabindex="-1"><span data-tab-label>{{ $leader['role'] ?? ('Leader '.($i + 1)) }}</span></button>
      @endforeach
    </div>
    <div id="leader-panels">
      @foreach(($leaders ?? []) as $i => $leader)
        <div class="member-panel" data-member-panel="leader-{{ $i }}" role="tabpanel" hidden>
          <div class="member-panel-grid">
            <x-image-picker
              picker-id="leader-photo-{{ $i }}"
              :action="route('admin.images.store')"
              image-slot="leader:{{ $i }}"
              :current="$leader['photo'] ?? ''"
              :current-alt="'Portrait of '.($leader['name'] ?? 'leader')"
              :label="'Portrait: '.($leader['name'] ?? ('Leader '.($i + 1)))"
              hint="Portrait, 3:4 works best (e.g. 600x800), face centered."
              submit-label="Replace portrait"
              aspect="portrait"
              icon="members"
              :remove-action="route('admin.images.destroy')"
              remove-label="Remove portrait"
              confirm-title="Replace portrait?"
              confirm-action="Upload portrait"
              remove-confirm-title="Remove portrait?"
              remove-confirm-message="The portrait is cleared from the draft immediately. A neutral placeholder is shown instead."
              remove-confirm-action="Remove portrait" />
            <div class="member-panel-fields">
              <div class="field">
                <label for="l-role-{{ $i }}">Role</label>
                <input id="l-role-{{ $i }}" type="text" name="leaders[{{ $i }}][role]" value="{{ old("leaders.$i.role", $leader['role'] ?? '') }}" required maxlength="120" />
              </div>
              <div class="field">
                <label for="l-name-{{ $i }}">Name</label>
                <input id="l-name-{{ $i }}" type="text" name="leaders[{{ $i }}][name]" value="{{ old("leaders.$i.name", $leader['name'] ?? '') }}" required maxlength="120" />
              </div>
              <input type="hidden" name="leaders[{{ $i }}][photo]" value="{{ $leader['photo'] ?? '' }}" />
            </div>
          </div>
        </div>
      @endforeach
    </div>
  </div>

  <div class="card">
    <h2 style="margin-top:0">Footer</h2>
    <div class="field">
      <label for="f-note">Bottom bar note</label>
      <input id="f-note" type="text" name="footer[note]" value="{{ old('footer.note', $footer['note'] ?? '') }}" required maxlength="255" />
    </div>
  </div>

  <div class="card">
    <h2 style="margin-top:0">Navigation links</h2>
    @foreach(($navigation ?? []) as $i => $item)
      <div class="member-row-form">
        <div class="field" style="margin-bottom:0">
          <label for="n-label-{{ $i }}">Label</label>
          <input id="n-label-{{ $i }}" type="text" name="navigation[{{ $i }}][label]" value="{{ old("navigation.$i.label", $item['label'] ?? '') }}" required maxlength="60" />
        </div>
        <div class="field" style="margin-bottom:0">
          <label for="n-href-{{ $i }}">Link target</label>
          <input id="n-href-{{ $i }}" type="text" name="navigation[{{ $i }}][href]" value="{{ old("navigation.$i.href", $item['href'] ?? '') }}" required maxlength="255" />
        </div>
      </div>
    @endforeach
  </div>

  <div class="actions">
    <button class="btn btn-primary" type="submit">Save draft</button>
    <a class="btn btn-quiet" href="{{ route('admin.dashboard') }}">Cancel</a>
  </div>
</form>

<div class="card" id="cms-branding">
  <div class="card-header"><div><span class="section-kicker">Logos &amp; branding</span><h2>Presentation assets</h2></div><span class="badge badge-muted">Draft only</span></div>
  <p class="muted">Council artwork and committee logos, separate from member portraits. Replacing an image updates the draft immediately; the live site changes only after Publish. Logos keep their original artwork and colors.</p>

  <h3 style="margin-top:1.25rem">Hero background</h3>
  <x-image-picker
    picker-id="branding-hero"
    :action="route('admin.images.store')"
    image-slot="hero"
    :current="$council['heroBackground'] ?? ''"
    current-alt="Hero background"
    label="Hero background"
    hint="Wide artwork behind the landing hero. JPG, PNG, or WebP up to 4 MB."
    submit-label="Replace image"
    aspect="wide"
    :remove-action="route('admin.images.destroy')"
    remove-label="Remove image"
    confirm-title="Replace hero image?"
    confirm-action="Upload image"
    remove-confirm-title="Remove hero image?"
    remove-confirm-action="Remove image" />

  <h3 style="margin-top:1.25rem">Committee logos</h3>
  @foreach(($committees ?? []) as $committee)
    <h4 style="margin:1rem 0 0">{{ $committee['abbr'] ?? $committee['id'] }} · {{ $committee['name'] ?? '' }}</h4>
    <x-image-picker
      picker-id="branding-logo-{{ $committee['id'] }}"
      :action="route('admin.images.store')"
      image-slot="logo:{{ $committee['id'] }}"
      :current="$committee['logo'] ?? ''"
      :current-alt="$committee['abbr'].' logo'"
      :label="$committee['abbr'].' logo'"
      hint="Shown with object-fit: contain. Never cropped or recolored."
      submit-label="Replace logo"
      aspect="logo"
      :remove-action="route('admin.images.destroy')"
      remove-label="Remove logo"
      confirm-title="Replace logo?"
      confirm-action="Upload logo"
      remove-confirm-title="Remove logo?"
      remove-confirm-action="Remove logo" />
  @endforeach

  <h3 style="margin-top:1.25rem">Hero carousel</h3>
  <p class="muted">Slides are configured per stable identifier (config <code>landing.logo_carousel</code> today; CMS-managed later). Official logo files replace the placeholders without component changes.</p>
  <ul class="branding-slide-list">
    @foreach(collect(config('landing.logo_carousel', []))->sortBy('order') as $slide)
      <li><strong>{{ $slide['order'] }}.</strong> {{ $slide['name'] }} <span class="muted">({{ $slide['id'] }}{{ empty($slide['image']) ? ', placeholder' : '' }}{{ empty($slide['visible']) ? ', hidden' : '' }})</span></li>
    @endforeach
  </ul>
</div>
@endsection
