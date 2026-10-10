@extends('layouts.admin')

@section('title', 'Edit committee')

@section('content')
<x-page-header title="Edit {{ $committee['abbr'] }}" subtitle="Identifier {{ $committee['id'] }} cannot be changed. Photos are managed in the image section below." :crumbs="[['label' => 'Committees', 'url' => route('admin.committees')], ['label' => 'Edit '.$committee['abbr']]]" />

<form method="POST" action="{{ route('admin.committees.update', $committee['id']) }}" id="committee-form"
  data-confirm
  data-confirm-title="Save committee changes?"
  data-confirm-message="Changes stay in the draft. The live site updates only after Publish."
  data-confirm-action="Save draft"
  data-confirm-variant="default">
  @csrf
  @method('PUT')
  <div class="card">
    <div class="grid2">
      <div class="field">
        <label for="abbr">Abbreviation</label>
        <input id="abbr" type="text" name="abbr" value="{{ old('abbr', $committee['abbr']) }}" required maxlength="20" />
      </div>
      <div class="field">
        <label for="form">Request form</label>
        <select id="form" name="form">
          <option value="">None</option>
          <option value="funds" {{ old('form', $committee['form']) === 'funds' ? 'selected' : '' }}>Funds</option>
          <option value="assistance" {{ old('form', $committee['form']) === 'assistance' ? 'selected' : '' }}>Assistance</option>
          <option value="tracking" {{ old('form', $committee['form']) === 'tracking' ? 'selected' : '' }}>Tracking</option>
        </select>
      </div>
    </div>
    <div class="field">
      <label for="name">Full name</label>
      <input id="name" type="text" name="name" value="{{ old('name', $committee['name']) }}" required maxlength="160" />
    </div>
    <div class="field">
      <label for="blurb">One-line description (leave empty to hide)</label>
      <input id="blurb" type="text" name="blurb" value="{{ old('blurb', $committee['blurb'] ?? '') }}" maxlength="500" />
    </div>
  </div>

  <div class="card">
    <h2 style="margin-top:0">Executive officer</h2>
    <div class="grid2">
      <div class="field">
        <label for="head-name">Name</label>
        <input id="head-name" type="text" name="head[name]" value="{{ old('head.name', $committee['head']['name'] ?? '') }}" required maxlength="120" />
      </div>
      <div class="field">
        <label for="head-position">Position</label>
        <input id="head-position" type="text" name="head[position]" value="{{ old('head.position', $committee['head']['position'] ?? 'Executive Officer') }}" required maxlength="120" />
      </div>
    </div>
  </div>

  <div class="card">
    <h2 style="margin-top:0">Members</h2>
    <p class="muted">Rank 1 is the most senior. Photos attach to rows in order.</p>
    <div id="member-rows">
      @foreach(old('members', $committee['members'] ?? []) as $i => $m)
        <div class="member-row-form">
          <div class="field" style="margin-bottom:0">
            <label>Name</label>
            <input type="text" name="members[{{ $i }}][name]" value="{{ is_array($m) ? ($m['name'] ?? '') : '' }}" required maxlength="120" />
          </div>
          <div class="field" style="margin-bottom:0">
            <label>Position</label>
            <input type="text" name="members[{{ $i }}][position]" value="{{ is_array($m) ? ($m['position'] ?? '') : '' }}" required maxlength="120" />
          </div>
          <div class="field" style="margin-bottom:0">
            <label>Rank</label>
            <input type="number" name="members[{{ $i }}][rank]" value="{{ is_array($m) ? ($m['rank'] ?? 5) : 5 }}" required min="1" max="99" />
          </div>
          <button class="btn btn-quiet" type="button" data-remove-row>Remove</button>
        </div>
      @endforeach
    </div>
    <div class="actions">
      <button class="btn btn-outline" type="button" id="add-member">Add member</button>
    </div>
  </div>

  <div class="actions">
    <button class="btn btn-primary" type="submit">Save draft</button>
    <a class="btn btn-quiet" href="{{ route('admin.committees') }}">Cancel</a>
  </div>
</form>

<template id="member-template">
  <div class="member-row-form">
    <div class="field" style="margin-bottom:0">
      <label>Name</label>
      <input type="text" data-name required maxlength="120" />
    </div>
    <div class="field" style="margin-bottom:0">
      <label>Position</label>
      <input type="text" data-position required maxlength="120" />
    </div>
    <div class="field" style="margin-bottom:0">
      <label>Rank</label>
      <input type="number" data-rank value="5" required min="1" max="99" />
    </div>
    <button class="btn btn-quiet" type="button" data-remove-row>Remove</button>
  </div>
</template>

<script>
(function () {
  const rows = document.getElementById('member-rows');
  const tpl = document.getElementById('member-template');
  function reindex() {
    rows.querySelectorAll('.member-row-form').forEach((row, i) => {
      row.querySelector('[data-name], input[name$="[name]"]').setAttribute('name', `members[${i}][name]`);
      row.querySelector('[data-position], input[name$="[position]"]').setAttribute('name', `members[${i}][position]`);
      row.querySelector('[data-rank], input[name$="[rank]"]').setAttribute('name', `members[${i}][rank]`);
    });
  }
  document.getElementById('add-member').addEventListener('click', () => {
    const clone = tpl.content.cloneNode(true);
    clone.querySelector('[data-name]').setAttribute('name', 'members[__i__][name]');
    clone.querySelector('[data-position]').setAttribute('name', 'members[__i__][position]');
    clone.querySelector('[data-rank]').setAttribute('name', 'members[__i__][rank]');
    rows.appendChild(clone);
    reindex();
  });
  rows.addEventListener('click', (e) => {
    if (e.target.closest('[data-remove-row]')) {
      e.target.closest('.member-row-form').remove();
      reindex();
    }
  });
})();
</script>

<div class="card">
  <h2 style="margin-top:0">Images for {{ $committee['abbr'] }}</h2>
  <p class="muted">JPG, PNG, or WebP up to 4 MB. Replace or remove an image without affecting the live site until Publish.</p>
  @php
    $slots = [
      ['slot' => 'logo:'.$committee['id'], 'label' => 'Committee logo', 'path' => $committee['logo'] ?? ''],
      ['slot' => 'head:'.$committee['id'], 'label' => 'Executive officer photo', 'path' => $committee['head']['photo'] ?? ''],
    ];
    foreach (($committee['members'] ?? []) as $i => $m) {
      $slots[] = ['slot' => \App\Services\UimContent::memberPhotoSlot($committee['id'], $m), 'label' => 'Photo: '.($m['name'] ?? ('Member '.($i + 1))), 'path' => $m['photo'] ?? ''];
    }
  @endphp
  @foreach($slots as $s)
    <div class="field" style="margin-top:1rem">
       <label for="committee-image-{{ $loop->index }}">{{ $s['label'] }}</label>
       <div class="image-editor" id="committee-image-{{ $loop->index }}">
      @if(!empty($s['path']))
         <img class="thumb" src="{{ $s['path'] }}" alt="Current image" loading="lazy" />
      @else
        <p class="muted">No image. A neutral placeholder is shown.</p>
      @endif
      <form method="POST" action="{{ route('admin.images.store') }}" enctype="multipart/form-data" style="margin-top:.5rem"
        data-confirm
        data-confirm-title="Upload committee image?"
        data-confirm-message="The image applies to the draft immediately."
        data-confirm-action="Upload image"
        data-confirm-variant="default">
        @csrf
        <input type="hidden" name="slot" value="{{ $s['slot'] }}" />
        <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp" required />
        <div class="actions">
         <button class="btn btn-outline" type="submit">Replace image</button>
        </div>
      </form>
      @if(!empty($s['path']))
        <form method="POST" action="{{ route('admin.images.destroy') }}" style="margin-top:.5rem"
          data-confirm
          data-confirm-title="Remove committee image?"
          data-confirm-message="The image is cleared from the draft immediately. A neutral placeholder is shown instead."
          data-confirm-action="Remove image"
          data-confirm-variant="danger">
          @csrf
          @method('DELETE')
          <input type="hidden" name="slot" value="{{ $s['slot'] }}" />
           <button class="btn btn-danger" type="submit">Remove image</button>
        </form>
       @endif
       </div>
    </div>
  @endforeach
</div>
@endsection
