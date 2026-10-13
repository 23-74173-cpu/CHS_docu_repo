@extends('layouts.admin')

@section('title', 'Site content')

@section('content')
<div class="admin-content admin-redesign ui-stack">
<x-page-header title="Site content" subtitle="Shape the public site without changing it live. Save a draft, preview it, then publish when it is ready." card-class="card-solid page-head-card" />

<div class="cms-publish-toolbar" role="region" aria-label="Draft publishing controls">
  <span class="cms-publish-status"><strong>Draft workspace</strong><span>{{ session('status', \App\Services\UimContent::hasUnpublishedChanges() ? 'Unpublished changes · review before publishing.' : 'Published version is current.') }}</span></span>
  <div class="cms-publish-actions">
    <button class="btn btn-small btn-primary" type="submit" form="cms-form">Save draft</button>
    <a class="btn btn-small btn-quiet" href="{{ route('admin.preview') }}"><x-icon name="preview" />Preview</a>
    <form method="POST" action="{{ route('admin.publish') }}" class="inline-form"
      data-confirm
      data-confirm-title="Publish to the live site?"
      data-confirm-message="All draft changes become visible to everyone on the public site."
      data-confirm-action="Publish"
      data-confirm-variant="default">
      @csrf
      <button class="btn btn-small btn-outline" type="submit">Publish</button>
    </form>
  </div>
</div>

<nav class="cms-nav" aria-label="Content sections" role="tablist" data-editor-tabs aria-controls="cms-panels">
  <button type="button" class="cms-nav-tab" id="cms-site-tab" role="tab" data-editor-tab="site" aria-controls="cms-site-panel" aria-selected="true">Site content<span class="dirty-dot" aria-hidden="true"> ●</span></button>
  <button type="button" class="cms-nav-tab" id="cms-leadership-tab" role="tab" data-editor-tab="leadership" aria-controls="cms-leadership-panel" aria-selected="false" tabindex="-1">Leadership<span class="dirty-dot" aria-hidden="true"> ●</span></button>
  <button type="button" class="cms-nav-tab" id="cms-branding-tab" role="tab" data-editor-tab="branding" aria-controls="cms-branding-panel" aria-selected="false" tabindex="-1">Logos &amp; branding<span class="dirty-dot" aria-hidden="true"> ●</span></button>
</nav>

<form id="cms-form" method="POST" action="{{ route('admin.content.update') }}" data-track-dirty
  data-confirm
  data-confirm-title="Save site content?"
  data-confirm-message="Changes stay in the draft. The live site updates only after Publish."
  data-confirm-action="Save draft"
  data-confirm-variant="default">
  @csrf
  @method('PUT')

<div id="cms-panels">
<section id="cms-site-panel" data-editor-panel="site" role="tabpanel" aria-labelledby="cms-site-tab">
  <div class="card-solid" id="cms-site">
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

  <div class="card-solid">
    <h2 style="margin-top:0">Footer</h2>
    <div class="field">
      <label for="f-note">Bottom bar note</label>
      <input id="f-note" type="text" name="footer[note]" value="{{ old('footer.note', $footer['note'] ?? '') }}" required maxlength="255" />
    </div>
  </div>

  <div class="card-solid">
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
</section>

<section id="cms-leadership-panel" data-editor-panel="leadership" role="tabpanel" aria-labelledby="cms-leadership-tab" hidden>
  <div class="card-solid" id="cms-leadership">
    <h2 style="margin-top:0">Leadership</h2>
    <p class="muted">One tab per leader. Details and portrait save together; switching tabs never loses unsaved changes.</p>
    <div class="member-tabs" role="tablist" aria-label="Leaders" data-member-tabs aria-controls="leader-panels">
      @foreach(($leaders ?? []) as $i => $leader)
        <button type="button" class="member-tab" role="tab" data-member-tab="leader-{{ $i }}" aria-selected="false" tabindex="-1"><span data-tab-label>{{ $leader['role'] ?? ('Leader '.($i + 1)) }}</span><span class="dirty-dot" aria-hidden="true"> ●</span></button>
      @endforeach
    </div>
    <div id="leader-panels">
      @foreach(($leaders ?? []) as $i => $leader)
        <div class="member-panel" data-member-panel="leader-{{ $i }}" role="tabpanel" hidden>
          <div class="member-panel-grid">
            <x-image-picker
              variant="tile"
              picker-id="leader-photo-{{ $i }}"
              :action="route('admin.images.store')"
              image-slot="leader:{{ $i }}"
              :current="$leader['photo'] ?? ''"
              :current-alt="'Portrait of '.($leader['name'] ?? 'leader')"
              :label="'Portrait: '.($leader['name'] ?? ('Leader '.($i + 1)))"
              :title="$leader['name'] ?? ('Leader '.($i + 1))"
              :meta="!empty($leader['photo']) ? basename($leader['photo']) : null"
              :chip="!empty($leader['photo']) ? 'Updated' : 'Draft only'"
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
</section>

<section class="card-solid" id="cms-branding-panel" data-editor-panel="branding" role="tabpanel" aria-labelledby="cms-branding-tab" hidden>
  <div class="card-header"><div><span class="section-kicker">Logos &amp; branding</span><h2>Presentation assets</h2></div><span class="badge badge-muted">Draft only</span></div>
  <p class="muted">Council artwork and committee logos, separate from member portraits. Replacing an image updates the draft immediately; the live site changes only after Publish. Logos keep their original artwork and colors.</p>

  <h3 style="margin-top:1.25rem">Council logo</h3>
  <div class="logo-grid">
    <x-image-picker
      variant="tile"
      picker-id="branding-logo-council"
      :action="route('admin.images.store')"
      image-slot="logo:council"
      :current="$council['logo'] ?? ''"
      current-alt="Council logo"
      label="Council logo"
      title="CHS SC"
      subtitle="Council seal"
      :meta="!empty($council['logo']) ? basename($council['logo']) : 'No logo yet'"
      :chip="!empty($council['logo']) ? 'Updated' : 'Draft only'"
      aspect="logo"
      hint="Shown with object-fit: contain. Never cropped or recolored."
      :remove-action="route('admin.images.destroy')"
      remove-label="Remove logo"
      confirm-title="Replace logo?"
      confirm-action="Upload logo"
      remove-confirm-title="Remove logo?"
      remove-confirm-action="Remove logo" />
  </div>

  <h3 style="margin-top:1.25rem">Committee logos</h3>
  <div class="logo-grid">
  @foreach(($committees ?? []) as $committee)
    <x-image-picker
      variant="tile"
      picker-id="branding-logo-{{ $committee['id'] }}"
      :action="route('admin.images.store')"
      image-slot="logo:{{ $committee['id'] }}"
      :current="$committee['logo'] ?? ''"
      :current-alt="$committee['abbr'].' logo'"
      :label="$committee['abbr'].' logo'"
      :title="$committee['abbr'] ?? $committee['id']"
      :subtitle="$committee['name'] ?? 'Name to be added'"
      :meta="!empty($committee['logo']) ? basename($committee['logo']) : 'No logo yet'"
      :chip="!empty($committee['logo']) ? 'Updated' : 'Draft only'"
      aspect="logo"
      hint="Shown with object-fit: contain. Never cropped or recolored."
      :remove-action="route('admin.images.destroy')"
      remove-label="Remove logo"
      confirm-title="Replace logo?"
      confirm-action="Upload logo"
      remove-confirm-title="Remove logo?"
      remove-confirm-action="Remove logo" />
  @endforeach
  </div>

  <details class="advanced" style="margin-top:1.25rem">
    <summary>Advanced</summary>
    <h3>Hero background (optional)</h3>
    <div class="hero-row">
      <x-image-picker
        variant="tile"
        picker-id="branding-hero"
        :action="route('admin.images.store')"
        image-slot="hero"
        :current="$council['heroBackground'] ?? ''"
        current-alt="Hero background"
        label="Hero background"
        title="Hero background (optional)"
        :meta="!empty($council['heroBackground']) ? basename($council['heroBackground']) : 'No image, using default color'"
        aspect="wide"
        hint="Not used by the current landing page. Leave empty unless a hero treatment is approved."
        :remove-action="route('admin.images.destroy')"
        remove-label="Remove image"
        confirm-title="Replace hero image?"
        confirm-action="Upload image"
        remove-confirm-title="Remove hero image?"
        remove-confirm-action="Remove image" />
    </div>
  </details>

  <h3 style="margin-top:1.25rem">Hero carousel</h3>
  <p class="muted">Slides are configured per stable identifier (config <code>landing.logo_carousel</code> today; CMS-managed later). Official logo files replace the placeholders without component changes.</p>
  <ul class="branding-slide-list">
    @foreach(collect(config('landing.logo_carousel', []))->sortBy('order') as $slide)
      <li><strong>{{ $slide['order'] }}.</strong> {{ $slide['name'] }} <span class="muted">({{ $slide['id'] }}{{ empty($slide['image']) ? ', placeholder' : '' }}{{ empty($slide['visible']) ? ', hidden' : '' }})</span></li>
    @endforeach
  </ul>
</section>
</div>
</form>
@stack('picker-forms')
 </div>
@endsection
