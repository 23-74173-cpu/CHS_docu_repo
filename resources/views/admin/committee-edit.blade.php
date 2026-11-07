@extends('layouts.admin')

@section('title', 'Edit committee')

@section('content')
@php
  $members = old('members', $committee['members'] ?? []);
  $memberIdOf = fn ($m) => is_array($m) ? ($m['member_id'] ?? \App\Services\UimContent::memberPhotoId($committee['id'], $m)) : '';
  $savedMembersById = collect($committee['members'] ?? [])->keyBy(fn (array $member): string => \App\Services\UimContent::memberPhotoId($committee['id'], $member));
  $standardPositions = ['Executive Officer', 'CFIM Head', 'Finance Officer', 'Deputy Finance Officer', 'Auditor', 'CFIM Member', 'CHEAR Head', 'Facilitating Officer', 'CHEAR Member', 'CADS Head', 'Secretary General / Facilitating Officer', 'Deputy Secretary', 'CADS Member', 'Member'];
  $positionOptions = fn ($current) => array_values(array_unique(array_merge($standardPositions, $current !== '' && $current !== null ? [$current] : [])));
@endphp
<div class="admin-committee-edit admin-redesign ui-stack">
<x-page-header plain title="Edit {{ $committee['abbr'] }}" subtitle="{{ ($committee['directory_only'] ?? false) ? 'Directory-only committee. No operational workspace or request form is available.' : 'Operational committee access is preserved by its stable identifier.' }}" :crumbs="[['label' => 'Committees', 'url' => route('admin.committees')], ['label' => 'Edit '.$committee['abbr']]]" />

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
<x-ui.tabs label="Committee sections" role="tablist" data-editor-tabs data-warn-dirty aria-controls="committee-editor-panels">
  <x-ui.tab :active="true" data-editor-tab="overview"><span>Overview</span></x-ui.tab>
  <x-ui.tab data-editor-tab="members"><span>Members</span></x-ui.tab>
</x-ui.tabs>

<x-ui.tab-panels id="committee-editor-panels">
  <section class="ui-connected__panel" data-editor-panel="overview" role="tabpanel" aria-label="Overview">
    <div class="panel-block">
      <div class="editor-tab-heading">
        <div class="editor-tab-heading-copy">
          <h2>Committee details</h2>
          <p class="editor-tab-heading-help">These details save to the draft. Publish makes public changes live.</p>
        </div>
      </div>
      <div class="committee-logo-editor">
        <h3>Committee logo</h3>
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
          :subtitle="$committee['name'] ?? ''"
          aspect="logo"
          :remove-action="route('admin.images.destroy')"
          remove-label="Remove logo"
          confirm-title="Replace logo?"
          confirm-action="Upload logo"
          remove-confirm-title="Remove logo?"
          remove-confirm-message="The logo is cleared from the draft immediately. A neutral placeholder is shown instead."
          remove-confirm-action="Remove logo" />
      </div>
      <div class="grid2">
        <div class="field">
          <label for="name">Full name</label>
          <input id="name" form="committee-form" type="text" name="name" value="{{ old('name', $committee['name']) }}" required maxlength="160" />
        </div>
        <div class="field">
          <label for="abbr">Abbreviation</label>
          <input id="abbr" form="committee-form" type="text" name="abbr" value="{{ old('abbr', $committee['abbr']) }}" required maxlength="20" />
        </div>
      </div>
      <div class="grid2">
        <div class="field">
          <label for="blurb">One-line description (leave empty to hide)</label>
          <input id="blurb" form="committee-form" type="text" name="blurb" value="{{ old('blurb', $committee['blurb'] ?? '') }}" maxlength="500" />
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
      </div>
      @if(!($committee['directory_only'] ?? false))
      <div class="field">
        <label for="google-form-url">Public request form link (Google Forms)</label>
        <input id="google-form-url" form="committee-form" type="url" name="google_form_url" value="{{ old('google_form_url', $committee['google_form_url'] ?? '') }}" maxlength="2048" aria-describedby="google-form-url-hint" />
        <p class="field-hint" id="google-form-url-hint">HTTPS docs.google.com/forms/ or forms.gle links only. Leave blank until available. Changes go live only after Publish.</p>
        @error('google_form_url')<p class="form-error" role="alert">{{ $message }}</p>@enderror
      </div>
      @endif
      <div class="field">
        <label for="display-order">Display order</label>
        <input id="display-order" form="committee-form" type="number" name="display_order" value="{{ old('display_order', $committee['display_order'] ?? 99) }}" required min="1" max="99" />
      </div>
    </div>
  </section>

  <section class="ui-connected__panel" data-editor-panel="members" role="tabpanel" aria-label="Members" hidden>
    <div class="panel-block">
      <div class="editor-tab-heading">
        <div class="editor-tab-heading-copy">
          <h2>Members</h2>
          <p class="editor-tab-heading-help">Member details save with Save draft. Portrait changes save to the draft immediately and stay linked to each member.</p>
          <p class="editor-tab-heading-help">Display order changes directory position only; it never grants permissions.</p>
        </div>
        <div class="editor-tab-heading-actions">
          <button class="btn btn-small btn-primary" type="button" id="add-member"><x-icon name="plus" />Add member</button>
        </div>
      </div>
      <div class="profile-card-head">
        <span class="section-kicker">Committee head</span><span class="badge">Executive officer</span>
      </div>
      @if(!empty($committee['head']))
      @php
        $headPosition = old('head.position', $committee['head']['position'] ?? 'Executive Officer');
      @endphp
      <div class="profile-card" data-member-card="head">
        <x-image-picker
          variant="tile"
          :simple="true"
          picker-id="head-photo-{{ $committee['id'] }}"
          :action="route('admin.images.store')"
          image-slot="head:{{ $committee['id'] }}"
          :current="$committee['head']['photo'] ?? ''"
          current-alt="Executive officer portrait"
          label="Executive officer portrait"
          aspect="portrait"
          icon="members"
          :remove-action="route('admin.images.destroy')"
          remove-label="Remove photo"
          confirm-title="Replace portrait?"
          confirm-action="Upload portrait"
          remove-confirm-title="Remove portrait?"
          remove-confirm-message="The portrait is cleared from the draft immediately. A neutral placeholder is shown instead."
          remove-confirm-action="Remove portrait" />
        <div class="profile-card-fields">
          <div class="field">
            <label for="head-name">Name</label>
            <input id="head-name" form="committee-form" type="text" name="head[name]" value="{{ old('head.name', $committee['head']['name'] ?? '') }}" required maxlength="120" />
          </div>
          <div class="field">
            <label for="head-position">Position</label>
            <select id="head-position" form="committee-form" name="head[position]" required>
              @foreach($positionOptions($headPosition) as $option)
                <option value="{{ $option }}" {{ $headPosition === $option ? 'selected' : '' }}>{{ $option }}</option>
              @endforeach
            </select>
          </div>
        </div>
      </div>
      @else
        <p class="muted">No head assigned. Add a name and position when confirmed.</p>
        <div class="grid2">
          <div class="field"><label for="head-name">Name</label><input id="head-name" form="committee-form" type="text" name="head[name]" value="{{ old('head.name') }}" maxlength="120" /></div>
          <div class="field"><label for="head-position">Position</label><input id="head-position" form="committee-form" type="text" name="head[position]" value="{{ old('head.position') }}" maxlength="120" /></div>
        </div>
      @endif
      <h3 class="members-subhead">Committee members</h3>
      <p class="member-order-help">Reorder committee members for the public directory. This order never grants permissions.</p>
      <div class="member-grid" id="member-grid" data-member-grid>
        @foreach($members as $i => $m)
          @php
            $mid = $memberIdOf($m);
            $mName = is_array($m) ? ($m['name'] ?? '') : '';
            $mPosition = old("members.$i.position", is_array($m) ? ($m['position'] ?? '') : '');
            $mPhoto = is_array($m) && filled($m['photo'] ?? null) ? $m['photo'] : ($savedMembersById->get($mid, [])['photo'] ?? '');
          @endphp
          <div class="profile-card" data-member-card="member" data-member-id="{{ $mid }}">
            <x-image-picker
              variant="tile"
              :simple="true"
              picker-id="member-photo-{{ $mid }}"
              :action="route('admin.images.store')"
              :image-slot="\App\Services\UimContent::memberPhotoSlot($committee['id'], is_array($m) ? $m : [])"
              :current="$mPhoto"
              :current-alt="'Portrait of '.($mName !== '' ? $mName : 'member')"
              :label="'Portrait: '.($mName !== '' ? $mName : 'Member '.($i + 1))"
              aspect="portrait"
              icon="members"
              :remove-action="route('admin.images.destroy')"
              remove-label="Remove photo"
              confirm-title="Replace portrait?"
              confirm-action="Upload portrait"
              remove-confirm-title="Remove portrait?"
              remove-confirm-message="The portrait is cleared from the draft immediately. A neutral placeholder is shown instead."
              remove-confirm-action="Remove portrait" />
            <div class="profile-card-fields">
              <input type="hidden" form="committee-form" name="members[{{ $i }}][member_id]" value="{{ $mid }}" />
              <input type="hidden" form="committee-form" name="members[{{ $i }}][rank]" value="{{ old("members.$i.rank", is_array($m) ? ($m['rank'] ?? ($i + 1)) : ($i + 1)) }}" data-member-rank />
              <div class="field">
                <label for="member-name-{{ $mid }}">Name</label>
                <input id="member-name-{{ $mid }}" form="committee-form" type="text" name="members[{{ $i }}][name]" value="{{ old("members.$i.name", $mName) }}" required maxlength="120" />
              </div>
              <div class="field">
                <label for="member-position-{{ $mid }}">Position</label>
                <select id="member-position-{{ $mid }}" form="committee-form" name="members[{{ $i }}][position]" required>
                  @foreach($positionOptions($mPosition) as $option)
                    <option value="{{ $option }}" {{ $mPosition === $option ? 'selected' : '' }}>{{ $option }}</option>
                  @endforeach
                </select>
              </div>
              <div class="member-order-controls" role="group" aria-label="Directory order controls">
                <span class="member-order-position" data-member-position>Order {{ $i + 1 }}</span>
                <button class="btn btn-quiet member-order-button" type="button" data-member-move-up aria-label="Move member up">Move up</button>
                <button class="btn btn-quiet member-order-button" type="button" data-member-move-down aria-label="Move member down">Move down</button>
                <button class="member-drag-handle" type="button" draggable="true" data-member-drag-handle aria-label="Drag to reorder member. Move up and Move down are also available.">↕</button>
              </div>
              <div class="member-card-remove">
                <button class="btn btn-ghost btn-danger-text btn-small" type="button" data-remove-row>Remove member</button>
              </div>
            </div>
          </div>
        @endforeach
        <x-ui.empty-state data-member-empty-state icon="members" title="No committee members yet." description="Add a member to include them in this directory." @if(count($members) > 0) hidden @endif />
      </div>
      <p class="visually-hidden" aria-live="polite" aria-atomic="true" data-member-order-live></p>
    </div>
  </section>

</x-ui.tab-panels>
</x-ui.connected>

<div class="editor-savebar" role="group" aria-label="Save changes">
  <p class="savebar-status" data-unsaved-indicator hidden>Unsaved changes</p>
  <p class="savebar-note">Saved as draft. Publish from Site content.</p>
  <p class="savebar-copy">Photos save to the draft immediately. Text changes save when you press Save draft.</p>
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
  <div class="profile-card" data-member-card="member" data-member-new>
    <x-image-picker
      variant="tile"
      :simple="true"
      picker-id="member-photo-__ID__"
      :action="route('admin.images.store')"
      image-slot="member:{{ $committee['id'] }}:__ID__"
      current=""
      current-alt="Member portrait"
      label="Portrait: new member"
      aspect="portrait"
      icon="members" />
    <div class="profile-card-fields">
      <input type="hidden" form="committee-form" name="members[0][member_id]" value="" />
      <p class="field-hint">Save the draft first, then return to upload this portrait.</p>
      <div class="field">
        <label>Full name</label>
        <input type="text" form="committee-form" name="members[0][name]" value="" required maxlength="120" />
      </div>
      <div class="field">
        <label>Position</label>
        <select form="committee-form" name="members[0][position]" required>
          <option value="Member" selected>Member</option>
          <option value="Facilitating Officer">Facilitating Officer</option>
          <option value="Secretary General / Facilitating Officer">Secretary General / Facilitating Officer</option>
          <option value="Deputy Secretary">Deputy Secretary</option>
          <option value="Finance Officer">Finance Officer</option>
          <option value="Deputy Finance Officer">Deputy Finance Officer</option>
          <option value="Auditor">Auditor</option>
          <option value="CFIM Member">CFIM Member</option>
          <option value="CHEAR Member">CHEAR Member</option>
          <option value="CADS Member">CADS Member</option>
        </select>
      </div>
      <input type="hidden" form="committee-form" name="members[0][rank]" value="1" data-member-rank />
      <div class="member-order-controls" role="group" aria-label="Directory order controls">
        <span class="member-order-position" data-member-position>Order 1</span>
        <button class="btn btn-quiet member-order-button" type="button" data-member-move-up aria-label="Move member up">Move up</button>
        <button class="btn btn-quiet member-order-button" type="button" data-member-move-down aria-label="Move member down">Move down</button>
        <button class="member-drag-handle" type="button" draggable="true" data-member-drag-handle aria-label="Drag to reorder member. Move up and Move down are also available.">↕</button>
      </div>
      <div class="member-card-remove">
        <button class="btn btn-ghost btn-danger-text btn-small" type="button" data-remove-row>Remove member</button>
      </div>
    </div>
  </div>
</template>
@push('quick-actions')
  <button type="button" class="qa-item" data-qa-click=".editor-savebar button[form='committee-form'][type='submit']"><x-icon name="check" /><span>Save draft</span></button>
  <a class="qa-item" href="{{ route('admin.preview') }}"><x-icon name="preview" /><span>Preview</span></a>
@endpush
  </div>
{{-- Picker forms outside the .ui-stack grid so empty forms never add row gaps. --}}
@stack('picker-forms')
@endsection
