@extends('layouts.admin')

@section('title', 'Site content')

@section('content')
@php
  $standardRoles = ['Adviser', 'President', 'VP Internal Affairs', 'VP External Affairs'];
  $navigationAnchors = [
      '#top' => 'Top of page',
      '#about' => 'About',
      '#leadership' => 'Leadership',
      '#committees' => 'Committees',
      '#contact' => 'Contact',
  ];
  $changedSectionNames = collect($changedSections ?? []);
  $changedSectionCount = $changedSectionNames->count();
  $publishConfirmMessage = $changedSectionCount > 0
      ? 'The following sections will go live together: '.$changedSectionNames->join(', ').'.'
      : 'There are no unpublished changes. Nothing new will go live.';
  $lastPublishedAt = $lastPublished?->published_at?->timezone(config('app.timezone'));
  $lastPublishedBy = $lastPublished?->publishedBy?->name ?? ($lastPublished ? 'Former administrator' : 'No publication recorded yet');
  $sectionChanged = fn (string $label): bool => $changedSectionNames->contains($label);
@endphp
<div class="admin-content admin-redesign ui-stack">
<x-page-header plain title="Site content" subtitle="Shape the public site without changing it live. Save a draft, preview it, then publish when it is ready." />

<div class="cms-publish-toolbar" role="region" aria-label="Draft publishing controls">
  <div class="cms-publish-status"><strong>Draft workspace</strong><span>{{ session('status', \App\Services\UimContent::hasUnpublishedChanges() ? 'Unpublished changes · review before publishing.' : 'Published version is current.') }}</span><small class="cms-publish-help">Photos save to the draft immediately. Text changes save when you press Save draft.</small></div>
  <div class="cms-publish-actions">
    <button class="btn btn-small btn-outline" type="submit" form="cms-form">Save draft</button>
    <a class="btn btn-small btn-quiet" href="{{ route('admin.preview') }}"><x-icon name="preview" />Preview</a>
    <form method="POST" action="{{ route('admin.publish') }}" class="inline-form"
      data-confirm
      data-confirm-title="Publish to the live site?"
      data-confirm-message="{{ $publishConfirmMessage }}"
      data-confirm-action="Publish"
      data-confirm-variant="default">
      @csrf
      <button class="btn btn-small btn-primary" type="submit">Publish</button>
    </form>
  </div>
</div>

<div class="cms-review-banner" role="status">
  <span class="cms-review-banner-dot" aria-hidden="true">●</span>
  <p>
    @if($changedSectionCount > 0)
      <strong>{{ $changedSectionCount }} {{ \Illuminate\Support\Str::plural('section', $changedSectionCount) }} {{ $changedSectionCount === 1 ? 'has' : 'have' }} unpublished changes.</strong>
    @else
      <strong>No unpublished changes.</strong>
    @endif
    @if($lastPublishedAt)
      Last published {{ $lastPublishedAt->format('M j, Y') }} by {{ $lastPublishedBy }}.
    @else
      {{ $lastPublishedBy }}.
    @endif
    <a href="#cms-review-panel" data-editor-tab-jump="review">Review changes</a>
  </p>
</div>

<x-ui.connected label="Content sections">
  <x-ui.tabs label="Content sections" role="tablist" data-editor-tabs data-warn-dirty aria-controls="cms-panels">
    <x-ui.tab :active="true" id="cms-hero-tab" role="tab" data-editor-tab="hero" aria-controls="cms-hero-panel">Hero &amp; footer<span class="dirty-dot" aria-hidden="true"> ●</span>@if($sectionChanged('Council and hero') || $sectionChanged('Footer'))<span class="cms-changed-dot" title="Has unpublished changes">●<span class="visually-hidden">Has unpublished changes</span></span>@endif</x-ui.tab>
    <x-ui.tab id="cms-nav-tab" role="tab" data-editor-tab="nav" aria-controls="cms-nav-panel">Navigation links<span class="dirty-dot" aria-hidden="true"> ●</span>@if($sectionChanged('Navigation'))<span class="cms-changed-dot" title="Has unpublished changes">●<span class="visually-hidden">Has unpublished changes</span></span>@endif</x-ui.tab>
    <x-ui.tab id="cms-leadership-tab" role="tab" data-editor-tab="leadership" aria-controls="cms-leadership-panel">Leadership<span class="dirty-dot" aria-hidden="true"> ●</span>@if($sectionChanged('Leadership'))<span class="cms-changed-dot" title="Has unpublished changes">●<span class="visually-hidden">Has unpublished changes</span></span>@endif</x-ui.tab>
    <x-ui.tab id="cms-branding-tab" role="tab" data-editor-tab="branding" aria-controls="cms-branding-panel">Logos &amp; branding<span class="dirty-dot" aria-hidden="true"> ●</span>@if($sectionChanged('Council and hero'))<span class="cms-changed-dot" title="Council logo changes are tracked with council content">●<span class="visually-hidden">Council logo changes are tracked with council content</span></span>@endif</x-ui.tab>
    <x-ui.tab id="cms-review-tab" class="cms-review-tab" role="tab" data-editor-tab="review" aria-controls="cms-review-panel" :badge="($changedSections ?? collect())->count() ?: null">Review changes</x-ui.tab>
  </x-ui.tabs>

  <x-ui.tab-panels id="cms-panels" class="cms-content-panels">
  <form id="cms-form" method="POST" action="{{ route('admin.content.update') }}" data-track-dirty
    data-confirm
    data-confirm-title="Save site content?"
    data-confirm-message="Changes stay in the draft. The live site updates only after Publish."
    data-confirm-action="Save draft"
    data-confirm-variant="default">
    @csrf
    @method('PUT')

  <x-ui.tab-panel id="cms-hero-panel" data-editor-panel="hero" aria-labelledby="cms-hero-tab">
    <div class="panel-block">
      <div class="editor-tab-heading">
        <h2>Hero &amp; footer</h2>
        <x-ui.info-popover label="About hero and footer">
          <p>These fields set the council identity, homepage hero copy, and footer details. Save draft to stage text changes; Publish makes them live.</p>
        </x-ui.info-popover>
      </div>
      <div class="cms-tab-subsection" id="cms-site">
        <h3>Identity</h3>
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
      </div>

      <div class="cms-tab-subsection">
        <h3>Hero</h3>
        <div class="field">
          <label for="c-welcome">Welcome line</label>
          <input id="c-welcome" type="text" name="council[welcome]" value="{{ old('council.welcome', $council['welcome'] ?? '') }}" required maxlength="255" />
          <p class="field-hint">Short text shown above the homepage heading.</p>
        </div>
        <div class="grid2">
          <div class="field">
            <label for="c-title">Homepage heading</label>
            <input id="c-title" type="text" name="council[title]" value="{{ old('council.title', $council['title'] ?? '') }}" required maxlength="120" />
          </div>
          <div class="field">
            <label for="c-tagline">Motto</label>
            <input id="c-tagline" type="text" name="council[tagline]" value="{{ old('council.tagline', $council['tagline'] ?? '') }}" required maxlength="120" />
          </div>
        </div>
      </div>

      <div class="cms-tab-subsection">
        <h3>Footer</h3>
        <div class="grid2">
          <div class="field">
            <label for="c-address">Address</label>
            <input id="c-address" type="text" name="council[address]" value="{{ old('council.address', $council['address'] ?? '') }}" required maxlength="255" />
          </div>
          <div class="field">
            <label for="f-note">Bottom note</label>
            <input id="f-note" type="text" name="footer[note]" value="{{ old('footer.note', $footer['note'] ?? '') }}" required maxlength="255" />
          </div>
        </div>
      </div>
    </div>

  </x-ui.tab-panel>

  <x-ui.tab-panel id="cms-nav-panel" data-editor-panel="nav" aria-labelledby="cms-nav-tab" :hidden="true">
    <div class="panel-block">
      <div class="editor-tab-heading">
        <h2>Navigation links</h2>
        <x-ui.info-popover label="About navigation links">
          <p>These links appear in the public site's navigation. Save draft to stage edits; Publish makes them live.</p>
        </x-ui.info-popover>
      </div>
      <div class="nav-grid-header" aria-hidden="true"><span>Label</span><span>Link target</span><span>Order and actions</span></div>
      <div data-nav-grid>
      @foreach(($navigation ?? []) as $i => $item)
        @php
          $linkLabel = old("navigation.$i.label", $item['label'] ?? '');
          $linkTarget = (string) old("navigation.$i.href", $item['href'] ?? '');
          $customTarget = ! array_key_exists($linkTarget, $navigationAnchors);
        @endphp
        <div class="member-row-form member-row-form--nav" data-nav-row>
          <div class="field" style="margin-bottom:0">
            <label class="visually-hidden" for="n-label-{{ $i }}">Navigation label</label>
            <input id="n-label-{{ $i }}" type="text" name="navigation[{{ $i }}][label]" value="{{ $linkLabel }}" required maxlength="60" />
          </div>
          <div class="field" style="margin-bottom:0">
            <select id="n-href-select-{{ $i }}" aria-label="Link target for {{ $linkLabel !== '' ? $linkLabel : 'navigation link' }}" data-nav-target-select data-name="navigation[{{ $i }}][href]" @if(!$customTarget) name="navigation[{{ $i }}][href]" @endif required>
              <option value="" disabled @selected($linkTarget === '')>Choose a section</option>
              @foreach($navigationAnchors as $anchor => $anchorLabel)
                <option value="{{ $anchor }}" @selected($linkTarget === $anchor)>{{ $anchorLabel }}</option>
              @endforeach
              <option value="__custom__" @selected($customTarget)>Custom URL</option>
            </select>
            <label class="visually-hidden" for="n-href-custom-{{ $i }}">Custom URL</label>
            <input id="n-href-custom-{{ $i }}" type="text" data-nav-custom-url data-name="navigation[{{ $i }}][href]" value="{{ $customTarget ? $linkTarget : '' }}" maxlength="255" @if($customTarget) name="navigation[{{ $i }}][href]" required @else disabled hidden @endif />
          </div>
          <div class="nav-row-tools" role="group" aria-label="Navigation link order and actions">
            <span class="nav-row-position" data-nav-order-position>Order {{ $i + 1 }}</span>
            <button class="btn btn-quiet nav-order-button" type="button" data-nav-move-up aria-label="Move navigation link up" @if($i === 0) disabled @endif>Move up</button>
            <button class="btn btn-quiet nav-order-button" type="button" data-nav-move-down aria-label="Move navigation link down" @if($i === count($navigation ?? []) - 1) disabled @endif>Move down</button>
            <button class="nav-drag-handle" type="button" draggable="true" data-nav-drag-handle aria-label="Drag to reorder navigation link. Move up and Move down are also available.">↕</button>
            <button class="btn btn-quiet btn-small nav-row-remove" type="button" aria-label="Remove link" data-nav-remove>Remove</button>
          </div>
        </div>
      @endforeach
      </div>
      <p class="visually-hidden" aria-live="polite" aria-atomic="true" data-nav-order-live></p>
      <div class="nav-add-row">
        <button class="btn btn-outline btn-small" type="button" data-nav-add>Add link</button>
      </div>
    </div>
  </x-ui.tab-panel>

  <x-ui.tab-panel id="cms-leadership-panel" data-editor-panel="leadership" aria-labelledby="cms-leadership-tab" :hidden="true">
    <div class="panel-block" id="cms-leadership">
      <div class="editor-tab-heading">
        <h2>Leadership</h2>
        <x-ui.info-popover label="About leadership profiles">
          <p>Names and roles save with Save draft. Portrait uploads save to the draft immediately; Publish makes all changes live.</p>
        </x-ui.info-popover>
      </div>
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
              remove-label="Remove photo"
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
      <div class="editor-tab-heading">
        <h2>Logos &amp; branding</h2>
        <x-ui.info-popover label="Logo update timing">
          <p>Logo changes save to the draft immediately. Publish makes them live.</p>
        </x-ui.info-popover>
      </div>

      <div class="cms-branding-section">
        <h3>Council logo</h3>
        <div class="logo-grid cms-council-logo-grid">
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
            remove-label="Remove logo"
            confirm-title="Replace logo?"
            confirm-action="Upload logo"
            remove-confirm-title="Remove logo?"
            remove-confirm-message="The custom logo is cleared from the draft immediately. The official seal is shown instead."
            remove-confirm-action="Remove logo" />
        </div>
      </div>

      <div class="cms-branding-section cms-branding-section--committees">
        <h3>Committee logos</h3>
        <div class="logo-grid cms-committee-logo-grid">
          @foreach(($committees ?? []) as $committee)
            <a class="cms-committee-logo-tile" href="{{ route('admin.committees.edit', $committee['id']) }}" aria-label="Edit {{ $committee['abbr'] }} on the committee page">
              @if(!empty($committee['logo']))
                <x-ui.img :src="$committee['logo']" :alt="$committee['abbr'].' logo'" width="56" height="56" />
              @else
                <span class="cms-committee-logo-fallback" aria-hidden="true">{{ $committee['abbr'] }}</span>
              @endif
              <strong>{{ $committee['abbr'] }}</strong>
              <span>Edit on committee page</span>
            </a>
          @endforeach
        </div>
      </div>
    </div>
  </x-ui.tab-panel>
  <x-ui.tab-panel id="cms-review-panel" data-editor-panel="review" aria-labelledby="cms-review-tab" :hidden="true">
    <div class="panel-block">
      <div class="editor-tab-heading">
        <h2>Draft review</h2>
        <x-ui.info-popover label="About draft review">
          <p>The list below shows content sections whose draft differs from the published version.</p>
        </x-ui.info-popover>
      </div>
      <div class="cms-review-heading">
        <p class="muted">Preview the draft before publishing. Publish makes all changed sections live together.</p>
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
              @if($section === 'Committees')
                <a class="cms-review-section-name" href="{{ route('admin.committees') }}">Committees · Review committee directory</a>
              @else
                <span class="cms-review-section-name">{{ $section }}</span>
              @endif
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
