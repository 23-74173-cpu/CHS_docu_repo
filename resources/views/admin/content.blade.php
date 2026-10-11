@extends('layouts.admin')

@section('title', 'Site content')

@section('content')
<x-page-header title="Site content" subtitle="Shape the public site without changing it live. Save a draft, preview it, then publish when it is ready.">
  <x-slot:actions>
    <a class="btn btn-quiet" href="{{ route('admin.preview') }}"><x-icon name="preview" />Preview draft</a>
  </x-slot:actions>
</x-page-header>

<form method="POST" action="{{ route('admin.content.update') }}"
  data-confirm
  data-confirm-title="Save site content?"
  data-confirm-message="Changes stay in the draft. The live site updates only after Publish."
  data-confirm-action="Save draft"
  data-confirm-variant="default">
  @csrf
  @method('PUT')

  <div class="card">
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

  <div class="card">
    <h2 style="margin-top:0">Leadership</h2>
    @foreach(($leaders ?? []) as $i => $leader)
      <div class="member-row-form">
        <div class="field" style="margin-bottom:0">
          <label for="l-role-{{ $i }}">Role</label>
          <input id="l-role-{{ $i }}" type="text" name="leaders[{{ $i }}][role]" value="{{ old("leaders.$i.role", $leader['role'] ?? '') }}" required maxlength="120" />
        </div>
        <div class="field" style="margin-bottom:0">
          <label for="l-name-{{ $i }}">Name</label>
          <input id="l-name-{{ $i }}" type="text" name="leaders[{{ $i }}][name]" value="{{ old("leaders.$i.name", $leader['name'] ?? '') }}" required maxlength="120" />
        </div>
        <input type="hidden" name="leaders[{{ $i }}][photo]" value="{{ $leader['photo'] ?? '' }}" />
        <div class="muted" style="font-size:.8rem">Portrait is managed below; this row keeps the current file.</div>
      </div>
    @endforeach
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

  <div class="card">
    <div class="card-header"><div><span class="section-kicker">Media library</span><h2>Images</h2></div><span class="badge badge-muted">Draft only</span></div>
    <p class="muted">JPG, PNG, or WebP up to 4 MB. Replace or remove an image here; changes apply to the draft immediately.</p>
  <div class="field" style="margin-top:1rem">
      <label for="hero-image">Hero background</label>
      <div class="image-editor" id="hero-image">
    @if(!empty($council['heroBackground']))
        <x-ui.img :src="$council['heroBackground']" alt="Current hero background" :width="160" :height="88" class="thumb thumb-wide" />
    @else
      <p class="muted">No custom background. The default artwork is used.</p>
    @endif
      <form method="POST" action="{{ route('admin.images.store') }}" enctype="multipart/form-data" style="margin-top:.5rem"
        data-confirm
         data-confirm-title="Replace hero image?"
         data-confirm-message="The image applies to the draft immediately."
        data-confirm-action="Upload image"
        data-confirm-variant="default">
      @csrf
      <input type="hidden" name="slot" value="hero" />
      <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp" required />
      <div class="actions">
       <button class="btn btn-outline" type="submit">Replace image</button>
      </div>
    </form>
    @if(!empty($council['heroBackground']))
        <form method="POST" action="{{ route('admin.images.destroy') }}" style="margin-top:.5rem"
          data-confirm
           data-confirm-title="Remove hero image?"
           data-confirm-message="The image is cleared from the draft immediately. A neutral placeholder is shown instead."
          data-confirm-action="Remove image"
          data-confirm-variant="danger">
        @csrf
        @method('DELETE')
        <input type="hidden" name="slot" value="hero" />
         <button class="btn btn-danger" type="submit">Remove image</button>
      </form>
    @endif
      </div>
  </div>
  @foreach(($leaders ?? []) as $i => $leader)
    <div class="field" style="margin-top:1rem">
      <label for="leader-image-{{ $i }}">Portrait: {{ $leader['name'] ?? ('Leader '.($i + 1)) }}</label>
      <div class="image-editor" id="leader-image-{{ $i }}">
       @if(!empty($leader['photo']))
          <x-ui.img :src="$leader['photo']" alt="Current portrait" :width="80" :height="80" class="thumb" />
       @else
         <p class="muted">No portrait. A neutral placeholder is shown.</p>
       @endif
       <p class="muted" style="margin-top:.5rem">Portrait, 3:4 works best (e.g. 600x800), face centered, similar background to the other photos.</p>
    <form method="POST" action="{{ route('admin.images.store') }}" enctype="multipart/form-data" style="margin-top:.5rem"
      data-confirm
       data-confirm-title="Replace portrait?"
      data-confirm-message="The image applies to the draft immediately."
      data-confirm-action="Upload image"
      data-confirm-variant="default">
        @csrf
        <input type="hidden" name="slot" value="leader:{{ $i }}" />
        <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp" required />
        <div class="actions">
         <button class="btn btn-outline" type="submit">Replace portrait</button>
        </div>
      </form>
      @if(!empty($leader['photo']))
      <form method="POST" action="{{ route('admin.images.destroy') }}" style="margin-top:.5rem"
        data-confirm
           data-confirm-title="Remove portrait?"
        data-confirm-message="The image is cleared from the draft immediately. The default artwork is used instead."
        data-confirm-action="Remove image"
        data-confirm-variant="danger">
          @csrf
          @method('DELETE')
          <input type="hidden" name="slot" value="leader:{{ $i }}" />
           <button class="btn btn-danger" type="submit">Remove portrait</button>
        </form>
       @endif
      </div>
    </div>
  @endforeach
</div>
@endsection
