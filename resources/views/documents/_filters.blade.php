@php
  $isAdmin = ($prefix ?? 'member') === 'admin';
  $showFilterForm = $isAdmin || !in_array($tab ?? '', ['shared', 'queue'], true);
@endphp
@if($showFilterForm)
  @if($isAdmin)
    <form method="GET" action="{{ route('admin.documents') }}" class="document-filter-form explorer-options-filters" id="documentFilters" aria-controls="documentResults" data-document-filter>
      <input type="hidden" name="q" value="{{ request('q') }}" />
      @if(request()->filled('sort'))<input type="hidden" name="sort" value="{{ request('sort') }}" />@endif
      @if(request()->filled('dir'))<input type="hidden" name="dir" value="{{ request('dir') }}" />@endif
      @if(request()->filled('folder'))<input type="hidden" name="folder" value="{{ request('folder') }}" />@endif
      <input type="hidden" name="view" value="{{ $view }}" data-view-input />
      @if(!empty($archived))<input type="hidden" name="archived" value="1" />@endif
      <fieldset class="document-filter-fields">
        <legend>Filter documents</legend>
        <div class="field"><label for="committee-{{ $prefix }}">Committee</label><select id="committee-{{ $prefix }}" name="committee"><option value="">All committees</option>@foreach($committees ?? [] as $id => $label)<option value="{{ $id }}" @selected(request('committee') === $id)>{{ $label }}</option>@endforeach</select></div>
        <div class="field"><label for="type-{{ $prefix }}">Type</label><select id="type-{{ $prefix }}" name="type"><option value="">All types</option>@foreach($typeKinds ?? [] as $kind => $label)<option value="{{ $kind }}" @selected(request('type') === $kind)>{{ $label }}</option>@endforeach</select></div>
        <div class="field"><label for="uploader-{{ $prefix }}">Uploader</label><select id="uploader-{{ $prefix }}" name="uploader"><option value="">Anyone</option>@foreach($uploaders ?? [] as $u)<option value="{{ $u->id }}" @selected((string) request('uploader') === (string) $u->id)>{{ $u->name }}</option>@endforeach</select></div>
        <div class="field"><label for="status-{{ $prefix }}">Status</label><select id="status-{{ $prefix }}" name="status"><option value="">All statuses</option>@foreach($statuses ?? [] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst(str_replace('_', ' ', $s)) }}</option>@endforeach</select></div>
        <label class="filter-check"><input type="checkbox" name="expiring" value="1" @checked(request()->boolean('expiring')) /> Expiring within 7 days</label>
      </fieldset>
    </form>
  @else
    <form method="GET" action="{{ route('member.documents') }}" class="document-filter-form explorer-options-filters" id="documentFilters" aria-controls="documentResults" data-document-filter>
      @if(request()->filled('sort'))<input type="hidden" name="sort" value="{{ request('sort') }}" />@endif
      @if(request()->filled('dir'))<input type="hidden" name="dir" value="{{ request('dir') }}" />@endif
      <input type="hidden" name="tab" value="{{ $tab ?? 'draft' }}" />
      @if(request()->filled('folder'))<input type="hidden" name="folder" value="{{ request('folder') }}" />@endif
      <input type="hidden" name="q" value="{{ request('q') }}" />
      <input type="hidden" name="view" value="{{ $view }}" data-view-input />
      <fieldset class="document-filter-fields">
        <legend>Filter documents</legend>
        <div class="field"><label for="type-{{ $prefix }}">Type</label><select id="type-{{ $prefix }}" name="type"><option value="">All types</option>@foreach($typeKinds ?? [] as $kind => $label)<option value="{{ $kind }}" @selected(request('type') === $kind)>{{ $label }}</option>@endforeach</select></div>
      </fieldset>
    </form>
  @endif
@endif
