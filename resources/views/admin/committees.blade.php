@extends('layouts.admin')

@section('title', 'Committees')

@section('content')
<div class="admin-committees admin-redesign ui-stack">
<x-page-header plain title="Committee management" subtitle="Public directory entries and request forms shown on the public site. Operational access is limited to CFIM, CHEAR, and CADS; directory membership does not create an account." />

<x-ui.card>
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
          <td data-label="Abbreviation"><strong>{{ $c['abbr'] }}</strong></td>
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
          <td data-label="Action"><a class="btn btn-small btn-outline" href="{{ route('admin.committees.edit', $c['id']) }}">Edit</a></td>
        </tr>
      @endforeach
        </tbody>
      </table>
    </div>
  @else
    <x-ui.empty-state icon="committees" title="No committees configured." description="Committees appear here once they are configured." />
  @endif
</x-ui.card>
 </div>
@endsection
