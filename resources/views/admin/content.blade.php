@extends('layouts.admin')

@section('title', 'Site content')

@section('content')
@php
  $standardRoles = ['Adviser', 'President', 'VP Internal Affairs', 'VP External Affairs'];
@endphp
<div class="admin-content admin-redesign ui-stack">
<x-page-header title="Site content" subtitle="Shape the public site without changing it live. Save a draft, preview it, then publish when it is ready." />

<div class="cms-publish-toolbar" role="region" aria-label="Draft publishing controls">
  <span class="cms-publish-status"><strong>Draft workspace</strong><span>{{ session('status', \App\Services\UimContent::hasUnpublishedChanges() ? 'Unpublished changes · review before publishing.' : 'Published version is current.') }}</span></span>
  <div class="cms-publish-actions">
    <button class="btn btn-small btn-outline" type="submit" form="cms-form">Save draft</button>
    <a class="btn btn-small btn-quiet" href="{{ route('admin.preview') }}"><x-icon name="preview" />Preview</a>
    <form method="POST" action="{{ route('admin.publish') }}" class="inline-form"
      data-confirm
      data-confirm-title="Publish to the live site?"
      data-confirm-message="All draft changes become visible to everyone on the public site."
      data-confirm-action="Publish"
      data-confirm-variant="default">
      @csrf
      <button class="btn btn-small btn-primary" type="submit">Publish</button>
    </form>
  </div>
</div>

<x-ui.connected label="Content sections">
  <x-ui.tabs label="Content sections" role="tablist" data-editor-tabs data-warn-dirty aria-controls="cms-panels">
    <x-ui.tab :active="true" id="cms-hero-tab" role="tab" data-editor-tab="hero" aria-controls="cms-hero-panel">Hero &amp; footer<span class="dirty-dot" aria-hidden="true"> ●</span></x-ui.tab>
    <x-ui.tab id="cms-nav-tab" role="tab" data-editor-tab="nav" aria-controls="cms-nav-panel">Navigation links<span class="dirty-dot" aria-hidden="true"> ●</span></x-ui.tab>
    <x-ui.tab id="cms-leadership-tab" role="tab" data-editor-tab="leadership" aria-controls="cms-leadership-panel">Leadership<span class="dirty-dot" aria-hidden="true"> ●</span></x-ui.tab>
    <x-ui.tab id="cms-branding-tab" role="tab" data-editor-tab="branding" aria-controls="cms-branding-panel">Logos &amp; branding<span class="dirty-dot" aria-hidden="true"> ●</span></x-ui.tab>
    <x-ui.tab id="cms-review-tab" class="cms-review-tab" role="tab" data-editor-tab="review" aria-controls="cms-review-panel" :badge="($changedSections ?? collect())->count() ?: null">Review changes</x-ui.tab>
  </x-ui.tabs>

  <x-ui.tab-panels id="cms-panels">
  <form id="cms-form" method="POST" action="{{ route('admin.content.update') }}" data-track-dirty
    data-confirm
    data-confirm-title="Save site content?"
    data-confirm-message="Changes stay in the draft. The live site updates only after Publish."
    data-confirm-action="Save draft"
    data-confirm-variant="default">
    @csrf
    @method('PUT')

  <x-ui.tab-panel id="cms-hero-panel" data-editor-panel="hero" aria-labelledby="cms-hero-tab">
    <div class="panel-block" id="cms-site">
      <h2>Council and hero</h2>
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
      <div class="field" style="margin-bottom:0">
        <label for="c-address">Address line (footer)</label>
        <input id="c-address" type="text" name="council[address]" value="{{ old('council.address', $council['address'] ?? '') }}" required maxlength="255" />
      </div>
    </div>

    <div class="panel-block">
      <h2>Footer</h2>
      <div class="field">
        <label for="f-note">Bottom bar note</label>
        <input id="f-note" type="text" name="footer[note]" value="{{ old('footer.note', $footer['note'] ?? '') }}" required maxlength="255" />
      </div>
    </div>

  </x-ui.tab-panel>

  <x-ui.tab-panel id="cms-nav-panel" data-editor-panel="nav" aria-labelledby="cms-nav-tab" :hidden="true">
    <div class="panel-block">
      <h2>Navigation links</h2>
      <div data-nav-grid>
      @foreach(($navigation ?? []) as $i => $item)
        <div class="member-row-form member-row-form--nav" data-nav-row>
          <div class="field" style="margin-bottom:0">
            <label for="n-label-{{ $i }}">Label</label>
            <input id="n-label-{{ $i }}" type="text" name="navigation[{{ $i }}][label]" value="{{ old("navigation.$i.label", $item['label'] ?? '') }}" required maxlength="60" />
          </div>
          <div class="field" style="margin-bottom:0">
            <label for="n-href-{{ $i }}">Link target</label>
            <input id="n-href-{{ $i }}" type="text" name="navigation[{{ $i }}][href]" value="{{ old("navigation.$i.href", $item['href'] ?? '') }}" required maxlength="255" />
          </div>
          <div class="field nav-row-remove" style="margin-bottom:0">
            <button class="btn btn-quiet btn-small" type="button" data-nav-remove>Remove</button>
          </div>
        </div>
      @endforeach
      </div>
      <div class="nav-add-row">
        <button class="btn btn-outline btn-small" type="button" data-nav-add>Add link</button>
      </div>
    </div>
  </x-ui.tab-panel>

  <x-ui.tab-panel id="cms-leadership-panel" data-editor-panel="leadership" aria-labelledby="cms-leadership-tab" :hidden="true">
    <div class="panel-block" id="cms-leadership">
      <h2>Leadership</h2>
      <p class="muted">All four profiles save together. Portraits stay proportional (3:4); names and roles edit in place.</p>
      <div class="leader-grid-4 profile-grid">
        @foreach(($leaders ?? []) as $i => $leader)
          @php
            $currentRole = old("leaders.$i.role", $leader['role'] ?? '');
            $currentName = old("leaders.$i.name", $leader['name'] ?? '');
            $nameFormatNeedsReview = $currentName !== '' && ! str_contains($currentName, ',');
            $roleOptions = array_unique(array_merge($standardRoles, $currentRole !== '' ? [$currentRole] : []));
          @endphp
          <div class="leader-card profile-card">
            <x-image-picker
              variant="tile"
              :simple="true"
              picker-id="leader-photo-{{ $i }}"
              :action="route('admin.images.store')"
              image-slot="leader:{{ $i }}"
              :current="$leader['photo'] ?? ''"
              :current-alt="'Portrait of '.($currentName !== '' ? $currentName : ($currentRole !== '' ? $currentRole : 'leader'))"
              :label="'Portrait: '.($currentName !== '' ? $currentName : ($currentRole !== '' ? $currentRole : 'Leader'))"
              aspect="portrait"
              icon="members"
              :remove-action="route('admin.images.destroy')"
              remove-label="Remove"
              confirm-title="Replace portrait?"
              confirm-action="Upload portrait"
              remove-confirm-title="Remove portrait?"
              remove-confirm-message="The portrait is cleared from the draft immediately. A neutral placeholder is shown instead."
              remove-confirm-action="Remove portrait" />
            <div class="leader-card-fields profile-card-fields">
              <div class="field">
                <div class="field-label-with-info">
                  <label for="l-name-{{ $i }}">Name</label>
                  <x-ui.info-popover :label="$nameFormatNeedsReview ? 'Name format needs review' : 'Name format guidance'">
                    <p>Expected format: Surname, First, Middle (e.g., Dela Cruz, Juan, Santos).</p>
                    @if($nameFormatNeedsReview)
                      <p class="field-hint field-hint--warning">This name is not in Surname, First, Middle format. It will still be saved.</p>
                    @endif
                  </x-ui.info-popover>
                </div>
                <input id="l-name-{{ $i }}" type="text" name="leaders[{{ $i }}][name]" value="{{ $currentName }}" required maxlength="120" data-leader-name />
              </div>
              <div class="field">
                <label for="l-role-{{ $i }}">Role</label>
                <select id="l-role-{{ $i }}" name="leaders[{{ $i }}][role]" required>
                  @foreach($roleOptions as $option)
                    <option value="{{ $option }}" {{ $currentRole === $option ? 'selected' : '' }}>{{ $option }}</option>
                  @endforeach
                </select>
              </div>
            </div>
          </div>
        @endforeach
      </div>
    </div>
  </x-ui.tab-panel>

  <x-ui.tab-panel id="cms-branding-panel" data-editor-panel="branding" aria-labelledby="cms-branding-tab" :hidden="true">
    @php
      // Display fallback only: the bundled official seal previews when the
      // draft holds no custom council logo. Nothing is written to the draft;
      // Replace uploads a custom logo, and there is nothing custom to remove.
      $councilLogo = $council['logo'] ?? '';
      $councilLogoPreview = $councilLogo !== '' ? $councilLogo : '/assets/logos/chs-sc-logo.png';
    @endphp
    <div class="panel-block">
      <div class="card-header cms-branding-heading">
        <div><span class="section-kicker">Logos &amp; branding</span><h2>Presentation assets</h2></div>
        <x-ui.info-popover label="About logos and branding">
          <p>Council artwork and committee logos are separate from member portraits. Replacing an image updates the draft immediately; the live site changes only after Publish.</p>
        </x-ui.info-popover>
      </div>

      <h3>Council logo</h3>
      <div class="logo-grid">
        <x-image-picker
          variant="tile"
          :simple="true"
          picker-id="branding-logo-council"
          :action="route('admin.images.store')"
          image-slot="logo:council"
          :current="$councilLogoPreview"
          current-alt="Council logo"
          label="Council logo"
          title="CHS SC"
          :subtitle="$councilLogo !== '' ? 'Council seal' : 'Council seal · official default'"
          aspect="logo"
          :remove-action="$councilLogo !== '' ? route('admin.images.destroy') : null"
          remove-label="Remove"
          confirm-title="Replace logo?"
          confirm-action="Upload logo"
          remove-confirm-title="Remove logo?"
          remove-confirm-message="The custom logo is cleared from the draft immediately. The official seal is shown instead."
          remove-confirm-action="Remove logo" />
      </div>

      <h3>Committee logos</h3>
      <div class="logo-grid">
      @foreach(($committees ?? []) as $committee)
        <x-image-picker
          variant="tile"
          :simple="true"
          picker-id="branding-logo-{{ $committee['id'] }}"
          :action="route('admin.images.store')"
          image-slot="logo:{{ $committee['id'] }}"
          :current="$committee['logo'] ?? ''"
          :current-alt="$committee['abbr'].' logo'"
          :label="$committee['abbr'].' logo'"
          :title="$committee['abbr'] ?? $committee['id']"
          :subtitle="$committee['name'] ?? 'Name to be added'"
          aspect="logo"
          :remove-action="route('admin.images.destroy')"
          remove-label="Remove"
          confirm-title="Replace logo?"
          confirm-action="Upload logo"
          remove-confirm-title="Remove logo?"
          remove-confirm-message="The logo is cleared from the draft immediately. A neutral placeholder is shown instead."
          remove-confirm-action="Remove logo" />
      @endforeach
      </div>
    </div>

    <div class="panel-block">
      <details class="advanced">
        <summary>Advanced</summary>
        <h3>Hero background (optional)</h3>
        <div class="hero-row">
          <x-image-picker
            variant="tile"
            :simple="true"
            picker-id="branding-hero"
            :action="route('admin.images.store')"
            image-slot="hero"
            :current="$council['heroBackground'] ?? ''"
            current-alt="Hero background"
            label="Hero background"
            title="Hero background (optional)"
            :subtitle="!empty($council['heroBackground']) ? '' : 'No image, using default color'"
            aspect="wide"
            :remove-action="route('admin.images.destroy')"
            remove-label="Remove"
            confirm-title="Replace hero image?"
            confirm-action="Upload image"
            remove-confirm-title="Remove hero image?"
            remove-confirm-message="The image is cleared from the draft immediately. The default color is shown instead."
            remove-confirm-action="Remove image" />
        </div>
        <p class="muted">Not used by the current landing page. Leave empty unless a hero treatment is approved.</p>
      </details>
    </div>
  </x-ui.tab-panel>
  <x-ui.tab-panel id="cms-review-panel" data-editor-panel="review" aria-labelledby="cms-review-tab" :hidden="true">
    <div class="panel-block">
      <div class="cms-review-heading">
        <div class="cms-review-copy">
          <h2>Draft review</h2>
          <p class="muted">These draft sections differ from the live site. Publish makes every listed change live together.</p>
        </div>
        <aside class="cms-review-meta" aria-label="Publication history">
          <span class="cms-review-meta-label">Last published</span>
          @if($lastPublished)
            <time datetime="{{ $lastPublished->published_at->toIso8601String() }}">{{ $lastPublished->published_at->timezone(config('app.timezone'))->format('M j, Y · g:i A') }}</time>
            <span class="cms-review-byline">by {{ $lastPublished->publishedBy?->name ?? 'Former administrator' }}</span>
          @else
            <span class="cms-review-byline">No publication recorded yet</span>
          @endif
        </aside>
      </div>
      @if(($changedSections ?? collect())->isNotEmpty())
        <ul class="cms-review-list" aria-label="Sections with unpublished changes">
          @foreach($changedSections as $section)
            <li>
              <span class="cms-review-section-name">{{ $section }}</span>
              <span class="cms-review-state"><x-icon name="edit" />Changed</span>
            </li>
          @endforeach
        </ul>
      @else
        <x-ui.empty-state variant="section" size="sm" icon="check-circle" title="No draft changes to review." description="The draft matches the published site." />
      @endif
    </div>
  </x-ui.tab-panel>
  </form>
  </x-ui.tab-panels>
</x-ui.connected>
@push('quick-actions')
  <button type="button" class="qa-item" data-qa-click=".cms-publish-actions button[form='cms-form'][type='submit']"><x-icon name="check" /><span>Save draft</span></button>
  <a class="qa-item" href="{{ route('admin.preview') }}"><x-icon name="preview" /><span>Preview</span></a>
  <button type="button" class="qa-item" data-qa-click=".cms-publish-actions form.inline-form button[type='submit']"><x-icon name="live" /><span>Publish</span></button>
  <button type="button" class="qa-item" data-qa-click="[data-nav-add]" data-qa-show-on-tab="nav"><x-icon name="plus" /><span>Add link</span></button>
@endpush
</div>
{{-- Picker upload/remove forms must live outside the .ui-stack grid: as grid
  items they each add a row gap, producing a large blank area below the card. --}}
@stack('picker-forms')
@endsection
