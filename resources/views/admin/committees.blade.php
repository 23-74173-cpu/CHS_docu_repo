@extends('layouts.admin')

@section('title', 'Committees')

@section('content')
<div class="admin-committees admin-redesign ui-stack">
<x-page-header plain title="Committees" subtitle="Manage committee directory entries and request forms">
  <x-slot:info><p>Operational access is limited to CFIM, CHEAR, and CADS; public directory membership does not create an account.</p></x-slot:info>
</x-page-header>

<x-ui.card>
  <div class="committee-directory-heading">
    <div><span class="committee-directory-kicker">Directory</span><h2>Committee directory</h2><p>Operational and directory-only committees available to the council.</p></div>
    <span class="committee-directory-count">{{ count($committees) }} {{ \Illuminate\Support\Str::plural('committee', count($committees)) }}</span>
  </div>
  @if(count($committees))
    <div class="committee-table-scroll">
      <table class="committee-table">
        <thead>
          <tr>
            <th scope="col">Logo</th>
            <th scope="col">Abbreviation</th>
            <th scope="col">Full name</th>
            <th scope="col">Status</th>
            <th scope="col">People</th>
            <th scope="col">Request form</th>
            <th scope="col">Action</th>
          </tr>
        </thead>
        <tbody>
      @foreach(collect($committees)->sortBy('display_order') as $c)
        @php($peopleCount = count($c['members'] ?? []) + (!empty($c['head']) ? 1 : 0))
        <tr class="committee-row">
          <td data-label="Logo">
            @if(!empty($c['logo']))
              <x-ui.img :src="$c['logo']" :alt="$c['abbr'].' logo'" width="48" height="48" class="committee-table-logo" />
            @else
              <span class="committee-logo-fallback" aria-label="{{ $c['abbr'] }} logo">{{ $c['abbr'] }}</span>
            @endif
          </td>
          <td data-label="Abbreviation"><strong>{{ $c['abbr'] }}</strong><span class="committee-mobile-name">{{ $c['name'] }}
            @if($c['directory_only'] ?? false)<span class="committee-type-badge committee-status-directory">Directory only</span>@endif
            @if($c['provisional'] ?? false)<span class="committee-provisional">Needs confirmation</span>@endif
          </span></td>
          <td data-label="Full name">
            <span class="committee-table-name">{{ $c['name'] }}</span>
            @if(!empty($c['blurb']))<span class="committee-table-description">{{ \Illuminate\Support\Str::limit($c['blurb'], 120) }}</span>@endif
          </td>
          <td data-label="Status">
            <span class="committee-type-badge {{ ($c['directory_only'] ?? false) ? 'committee-status-directory' : 'committee-status-operational' }}">{{ ($c['directory_only'] ?? false) ? 'Directory only' : 'Operational' }}</span>
            @if($c['provisional'] ?? false)<span class="committee-provisional">Needs confirmation</span>@endif
          </td>
          <td data-label="People">{{ $peopleCount }} {{ \Illuminate\Support\Str::plural('person', $peopleCount) }}</td>
          <td data-label="Request form">{{ $c['form'] ? ucfirst($c['form']).' form' : 'No request form' }}</td>
          <td data-label="Action">
            <a class="btn btn-small btn-outline committee-desktop-edit" href="{{ route('admin.committees.edit', $c['id']) }}">Edit</a>
            <button type="button" class="icon-btn committee-mobile-details-trigger" data-open-modal="committeeDetails-{{ $c['id'] }}" aria-label="Details for {{ $c['abbr'] }}"><x-icon name="info" /></button>
          </td>
        </tr>
      @endforeach
        </tbody>
      </table>
    </div>
  @else
    <x-ui.empty-state icon="committees" title="No committees configured." description="Committees appear here once they are configured." />
  @endif
</x-ui.card>
@foreach($committees as $c)
  <x-modal :id="'committeeDetails-'.$c['id']" :title="$c['abbr'].' · Committee details'">
    <dl class="committee-detail-fields">
      <div><dt>Full name</dt><dd>{{ $c['name'] }}</dd></div>
      @if(!empty($c['blurb']))<div><dt>Purpose</dt><dd>{{ $c['blurb'] }}</dd></div>@endif
      <div><dt>Status</dt><dd>
        {{ ($c['directory_only'] ?? false) ? 'Directory only' : 'Operational' }}
        @if($c['provisional'] ?? false)
          · Needs confirmation
        @endif
      </dd></div>
      <div><dt>People</dt><dd>{{ count($c['members'] ?? []) + (!empty($c['head']) ? 1 : 0) }}</dd></div>
      <div><dt>Request form</dt><dd>{{ $c['form'] ? ucfirst($c['form']).' form' : 'No request form' }}</dd></div>
    </dl>
    <x-slot:footer><a class="btn btn-primary" href="{{ route('admin.committees.edit', $c['id']) }}">Edit committee</a></x-slot:footer>
  </x-modal>
@endforeach
 </div>
@endsection
