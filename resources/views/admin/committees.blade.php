@extends('layouts.admin')

@section('title', 'Committees')

@section('content')
<div class="admin-committees admin-redesign ui-stack">
<x-page-header title="Committee management" subtitle="Manage all 10 public committees. Operational access remains limited to CFIM, CHEAR, CADS; directory membership never creates an account." />

<x-ui.card kicker="Directory" title="Committees">
  <div class="document-list-head">
    <p class="list-count" role="status">{{ count($committees) }} committees</p>
  </div>
  @if(count($committees))
    <div class="committee-grid">
      @foreach(collect($committees)->sortBy('display_order') as $c)
        <article class="document-card committee-card {{ ($c['directory_only'] ?? false) ? 'committee-card-directory' : 'committee-card-operational' }}">
          <div class="document-file" aria-hidden="true">
            <x-icon name="committees" />
            <span>{{ $c['abbr'] }}</span>
          </div>
          <div class="document-summary">
            <h2 class="document-title">{{ $c['name'] }}</h2>
             <p class="committee-kind">{{ ($c['directory_only'] ?? false) ? 'Directory record · no operational workspace' : 'Operational workspace' }}</p>
            @if($c['provisional'] ?? false)
              <p class="form-note">Provisional record · confirm official name and abbreviation.</p>
            @endif
            @if(!empty($c['blurb']))
              <p class="document-description">{{ \Illuminate\Support\Str::limit($c['blurb'], 120) }}</p>
            @endif
             <div class="document-labels">
               <span class="document-committee">{{ $c['abbr'] }}</span>
               <span class="committee-type-badge">{{ ($c['directory_only'] ?? false) ? 'Directory only' : 'Operational' }}</span>
              <span class="document-status">{{ count($c['members'] ?? []) + (!empty($c['head']) ? 1 : 0) }} {{ \Illuminate\Support\Str::plural('person', count($c['members'] ?? []) + (!empty($c['head']) ? 1 : 0)) }}</span>
              <span class="document-status">{{ $c['form'] ? ucfirst($c['form']).' form' : 'No request form' }}</span>
            </div>
          </div>
          <dl class="document-meta">
            <div><dt>Roster</dt><dd>{{ count($c['members'] ?? []) + (!empty($c['head']) ? 1 : 0) }} people</dd></div>
            <div><dt>Request form</dt><dd>{{ $c['form'] ? ucfirst($c['form']) : 'None' }}</dd></div>
            <div><dt>Identifier</dt><dd>{{ $c['id'] }}</dd></div>
          </dl>
          <div class="document-actions">
             <a class="btn btn-small {{ ($c['directory_only'] ?? false) ? 'btn-outline' : 'btn-primary' }}" href="{{ route('admin.committees.edit', $c['id']) }}">{{ ($c['directory_only'] ?? false) ? 'Edit record' : 'Open committee' }}</a>
          </div>
        </article>
      @endforeach
    </div>
  @else
    <x-ui.empty-state icon="committees" title="No committees configured." />
  @endif
</x-ui.card>
 </div>
@endsection
