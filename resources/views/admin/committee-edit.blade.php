@extends('layouts.admin')

@section('title', 'Edit committee')

@section('content')
@php
  $members = old('members', $committee['members'] ?? []);
  $memberIdOf = fn ($m) => is_array($m) ? ($m['member_id'] ?? \App\Services\UimContent::memberPhotoId($committee['id'], $m)) : '';
  $shortTab = function ($name) {
    $surname = trim(explode(',', (string) $name)[0] ?? '');
    $words = preg_split('/\s+/', $surname !== '' ? $surname : (string) $name, -1, PREG_SPLIT_NO_EMPTY);
    return $words !== [] ? implode(' ', array_slice($words, 0, 2)) : 'New member';
  };
@endphp
<div class="admin-committee-edit admin-redesign ui-stack">
<x-page-header title="Edit {{ $committee['abbr'] }}" subtitle="{{ ($committee['directory_only'] ?? false) ? 'Directory-only committee. No operational workspace or request form is available.' : 'Operational committee access is preserved by its stable identifier.' }} Everything below saves to the draft together." :crumbs="[['label' => 'Committees', 'url' => route('admin.committees')], ['label' => 'Edit '.$committee['abbr']]]" />

<form method="POST" action="{{ route('admin.committees.update', $committee['id']) }}" id="committee-form" data-track-dirty
  data-confirm
  data-confirm-title="Save committee changes?"
  data-confirm-message="Changes stay in the draft. The live site updates only after Publish."
  data-confirm-action="Save draft"
  data-confirm-variant="default">
  @csrf
  @method('PUT')
</form>

<x-ui.connected label="Committee sections">
<x-ui.tabs label="Committee sections" role="tablist" data-editor-tabs aria-controls="committee-editor-panels">
  <x-ui.tab :active="true" data-editor-tab="overview"><span>Overview</span></x-ui.tab>
  <x-ui.tab data-editor-tab="members"><span>Members</span></x-ui.tab>
  <x-ui.tab data-editor-tab="branding"><span>Branding</span></x-ui.tab>
</x-ui.tabs>

<x-ui.tab-panels id="committee-editor-panels">
  <section class="ui-connected__panel" data-editor-panel="overview" role="tabpanel" aria-label="Overview">
    <div class="card">
      <h2 style="margin-top:0">Committee details</h2>
      <div class="grid2">
        <div class="field">
          <label for="abbr">Abbreviation</label>
          <input id="abbr" form="committee-form" type="text" name="abbr" value="{{ old('abbr', $committee['abbr']) }}" required maxlength="20" />
        </div>
        <div class="field">
          <label for="form">Request form</label>
          <select id="form" form="committee-form" name="form" {{ ($committee['directory_only'] ?? false) ? 'disabled' : '' }}>
            <option value="">None</option>
            <option value="funds" {{ old('form', $committee['form']) === 'funds' ? 'selected' : '' }}>Funds</option>
            <option value="assistance" {{ old('form', $committee['form']) === 'assistance' ? 'selected' : '' }}>Assistance</option>
            <option value="tracking" {{ old('form', $committee['form']) === 'tracking' ? 'selected' : '' }}>Tracking</option>
          </select>
        </div>
        <div class="field">
          <label for="display-order">Display Order</label>
          <input id="display-order" form="committee-form" type="number" name="display_order" value="{{ old('display_order', $committee['display_order'] ?? 99) }}" required min="1" max="99" />
        </div>
      </div>
      <div class="field">
        <label for="name">Full name</label>
        <input id="name" form="committee-form" type="text" name="name" value="{{ old('name', $committee['name']) }}" required maxlength="160" />
      </div>
      <div class="field">
        <label for="blurb">One-line description (leave empty to hide)</label>
        <input id="blurb" form="committee-form" type="text" name="blurb" value="{{ old('blurb', $committee['blurb'] ?? '') }}" maxlength="500" />
      </div>
    </div>

    <div class="card">
      <h2 style="margin-top:0">Executive officer</h2>
      @if(!empty($committee['head']))
      <div class="member-panel-grid">
        <x-image-picker
          variant="tile"
          picker-id="head-photo-{{ $committee['id'] }}"
          :action="route('admin.images.store')"
          image-slot="head:{{ $committee['id'] }}"
          :current="$committee['head']['photo'] ?? ''"
          current-alt="Executive officer portrait"
          label="Executive officer portrait"
          :title="$committee['head']['name'] ?? 'Executive officer'"
          :subtitle="$committee['head']['position'] ?? ''"
          :meta="!empty($committee['head']['photo']) ? basename($committee['head']['photo']) : null"
          :chip="!empty($committee['head']['photo']) ? 'Updated' : 'Draft only'"
          hint="Portrait, 3:4 works best (e.g. 600x800), face centered."
          aspect="portrait"
          icon="members"
          :remove-action="route('admin.images.destroy')"
          remove-label="Remove"
          confirm-title="Replace portrait?"
          confirm-action="Upload portrait"
          remove-confirm-title="Remove portrait?"
          remove-confirm-message="The portrait is cleared from the draft immediately. A neutral placeholder is shown instead."
          remove-confirm-action="Remove portrait" />
        <div class="member-panel-fields">
          <div class="field">
            <label for="head-name">Name</label>
            <input id="head-name" form="committee-form" type="text" name="head[name]" value="{{ old('head.name', $committee['head']['name'] ?? '') }}" required maxlength="120" />
          </div>
          <div class="field">
            <label for="head-position">Position</label>
            <input id="head-position" form="committee-form" type="text" name="head[position]" value="{{ old('head.position', $committee['head']['position'] ?? 'Executive Officer') }}" required maxlength="120" />
          </div>
        </div>
      </div>
      @else
        <p class="muted">No committee head is assigned. Add the name and position below when confirmed.</p>
        <div class="grid2">
          <div class="field"><label for="head-name">Name</label><input id="head-name" form="committee-form" type="text" name="head[name]" value="{{ old('head.name') }}" maxlength="120" /></div>
          <div class="field"><label for="head-position">Position</label><input id="head-position" form="committee-form" type="text" name="head[position]" value="{{ old('head.position') }}" maxlength="120" /></div>
        </div>
      @endif
    </div>
  </section>

  <section class="ui-connected__panel" data-editor-panel="members" role="tabpanel" aria-label="Members" hidden>
    <div class="card">
      <div class="section-head-row">
        <div>
          <h2 style="margin:0">Members</h2>
          <p class="muted" style="margin:.35rem 0 0">Details and portraits save together; switching tabs never loses unsaved changes. Portraits follow the stable member identity, so reordering never moves a photo.</p>
        </div>
        <button class="btn btn-small btn-primary" type="button" id="add-member"><x-icon name="plus" />Add member</button>
      </div>
      <div class="member-tabs member-tabs-nested" role="tablist" aria-label="Committee members" data-member-tabs aria-controls="member-panels">
        @foreach($members as $m)
          @php($mid = $memberIdOf($m))
          <button type="button" class="member-tab" role="tab" data-member-tab="{{ $mid }}" aria-selected="false" tabindex="-1"><span data-tab-label>{{ $shortTab(is_array($m) ? ($m['name'] ?? '') : '') }}</span></button>
        @endforeach
      </div>
      <div id="member-panels">
        @foreach($members as $i => $m)
          @php($mid = $memberIdOf($m))
          <div class="member-panel" data-member-panel="{{ $mid }}" role="tabpanel" hidden>
            <div class="member-panel-grid">
              <x-image-picker
                variant="tile"
                picker-id="member-photo-{{ $mid }}"
                :action="route('admin.images.store')"
                :image-slot="\App\Services\UimContent::memberPhotoSlot($committee['id'], is_array($m) ? $m : [])"
                :current="is_array($m) ? ($m['photo'] ?? '') : ''"
                :current-alt="'Portrait of '.(is_array($m) ? ($m['name'] ?? 'member') : 'member')"
                :label="'Portrait: '.(is_array($m) && !empty($m['name']) ? $m['name'] : 'Member '.($i + 1))"
                :title="is_array($m) ? ($m['name'] ?? 'Member '.($i + 1)) : 'Member '.($i + 1)"
                :subtitle="is_array($m) ? ($m['position'] ?? '') : ''"
                :meta="is_array($m) && !empty($m['photo']) ? basename($m['photo']) : null"
                :chip="is_array($m) && !empty($m['photo']) ? 'Updated' : 'Draft only'"
                hint="Portrait, 3:4 works best (e.g. 600x800), face centered."
                aspect="portrait"
                icon="members"
                :remove-action="route('admin.images.destroy')"
                remove-label="Remove"
                confirm-title="Replace portrait?"
                confirm-action="Upload portrait"
                remove-confirm-title="Remove portrait?"
                remove-confirm-message="The portrait is cleared from the draft immediately. A neutral placeholder is shown instead."
                remove-confirm-action="Remove portrait" />
              <div class="member-panel-fields">
                <input type="hidden" form="committee-form" name="members[{{ $i }}][member_id]" value="{{ $mid }}" />
                <div class="field">
                  <label for="member-name-{{ $mid }}">Full name</label>
                  <input id="member-name-{{ $mid }}" form="committee-form" type="text" name="members[{{ $i }}][name]" value="{{ is_array($m) ? ($m['name'] ?? '') : '' }}" required maxlength="120" />
                </div>
                <div class="field">
                  <label for="member-position-{{ $mid }}">Position</label>
                  <input id="member-position-{{ $mid }}" form="committee-form" type="text" name="members[{{ $i }}][position]" value="{{ is_array($m) ? ($m['position'] ?? '') : '' }}" required maxlength="120" />
                </div>
                <div class="field">
                  <label for="member-order-{{ $mid }}">Display Order</label>
                  <input id="member-order-{{ $mid }}" form="committee-form" type="number" name="members[{{ $i }}][rank]" value="{{ is_array($m) ? ($m['rank'] ?? 5) : 5 }}" required min="1" max="99" />
                  <p class="field-hint">Lower numbers appear earlier in the member directory. Order never grants permissions.</p>
                </div>
                <div class="member-remove-confirm">
                  <button class="btn btn-quiet btn-small" type="button" data-remove-row>Remove</button>
                </div>
              </div>
            </div>
          </div>
        @endforeach
      </div>
    </div>
  </section>

  <section class="ui-connected__panel" data-editor-panel="branding" role="tabpanel" aria-label="Branding" hidden>
    <div class="card">
      <h2 style="margin-top:0">Committee logo</h2>
      <p class="muted">Logos keep their original artwork and colors, shown with <code>object-fit: contain</code>. Related artwork lives under Site content → Logos &amp; branding.</p>
      <div class="logo-grid">
      <x-image-picker
        variant="tile"
        picker-id="branding-logo-{{ $committee['id'] }}"
        :action="route('admin.images.store')"
        image-slot="logo:{{ $committee['id'] }}"
        :current="$committee['logo'] ?? ''"
        :current-alt="$committee['abbr'].' logo'"
        :label="$committee['abbr'].' logo'"
        :title="$committee['abbr'] ?? $committee['id']"
        :subtitle="$committee['name'] ?? ''"
        :meta="!empty($committee['logo']) ? basename($committee['logo']) : 'No logo yet'"
        :chip="!empty($committee['logo']) ? 'Updated' : 'Draft only'"
        hint="JPG, PNG, or WebP up to 4 MB. Shown with object-fit: contain."
        aspect="logo"
        :remove-action="route('admin.images.destroy')"
        remove-label="Remove"
        confirm-title="Replace logo?"
        confirm-action="Upload logo"
        remove-confirm-title="Remove logo?"
        remove-confirm-action="Remove logo" />
      </div>
    </div>
  </section>
</x-ui.tab-panels>
</x-ui.connected>

<div class="editor-savebar" role="group" aria-label="Save changes">
  <p class="savebar-status" data-unsaved-indicator hidden>Unsaved changes</p>
  <div class="savebar-actions">
    <a class="btn btn-quiet" href="{{ route('admin.committees') }}" data-discard-guard data-discard-form="committee-form"
      data-confirm-title="Discard unsaved changes?"
      data-confirm-message="Edits on this page are lost. Saved drafts are kept."
      data-confirm-action="Discard changes"
      data-confirm-variant="danger">Cancel</a>
    <button class="btn btn-primary" type="submit" form="committee-form">Save draft</button>
  </div>
</div>

<template id="member-template">
  <button type="button" class="member-tab" role="tab" data-member-tab="__ID__" aria-selected="false" tabindex="-1"><span data-tab-label>New member</span></button>
  <div class="member-panel" data-member-panel="__ID__" role="tabpanel" hidden>
    <div class="member-panel-grid">
      <x-image-picker
        variant="tile"
        picker-id="member-photo-__ID__"
        :action="route('admin.images.store')"
        image-slot="member:{{ $committee['id'] }}:__ID__"
        current=""
        current-alt="Member portrait"
        label="Portrait: new member"
        title="New member"
        chip="Draft only"
        hint="Save the draft first, then return to upload this portrait. Portrait, 3:4 works best."
        aspect="portrait"
        icon="members" />
      <div class="member-panel-fields">
        <input type="hidden" form="committee-form" name="members[0][member_id]" value="" />
        <div class="field">
          <label>Full name</label>
          <input type="text" form="committee-form" name="members[0][name]" value="" required maxlength="120" />
        </div>
        <div class="field">
          <label>Position</label>
          <input type="text" form="committee-form" name="members[0][position]" value="" required maxlength="120" />
        </div>
        <div class="field">
          <label>Display Order</label>
          <input type="number" form="committee-form" name="members[0][rank]" value="5" required min="1" max="99" />
          <p class="field-hint">Lower numbers appear earlier in the member directory. Order never grants permissions.</p>
        </div>
        <div class="member-remove-confirm">
          <button class="btn btn-quiet btn-small" type="button" data-remove-row>Remove</button>
        </div>
      </div>
    </div>
  </div>
</template>
@stack('picker-forms')
  </div>
@endsection
