@extends('layouts.admin')

@section('title', 'Committees')

@section('content')
<x-page-header title="Committee management" subtitle="Manage all 10 public committees. Operational access remains limited to CFIM, CHEAR, CADS; directory membership never creates an account." />

<div class="card document-list-shell committee-index">
  <div class="document-list-head">
    <p class="list-count" role="status">{{ count($committees) }} committees</p>
  </div>
  @if(count($committees))
    <div class="committee-grid">
      @foreach(collect($committees)->sortBy('display_order') as $c)
        <article class="document-card">
          <div class="document-file" aria-hidden="true">
            <x-icon name="committees" />
            <span>{{ $c['abbr'] }}</span>
          </div>
          <div class="document-summary">
            <h2 class="document-title">{{ $c['name'] }}</h2>
            <p class="muted" style="margin-top:.25rem">{{ ($c['directory_only'] ?? false) ? 'Council directory · no operational workspace' : 'UIM operational committee' }}</p>
            @if($c['provisional'] ?? false)
              <p class="form-note">Provisional record · confirm official name and abbreviation.</p>
            @endif
            @if(!empty($c['blurb']))
              <p class="document-description">{{ \Illuminate\Support\Str::limit($c['blurb'], 120) }}</p>
            @endif
            <div class="document-labels">
              <span class="document-committee">{{ $c['abbr'] }}</span>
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
            <a class="btn btn-small btn-primary" href="{{ route('admin.committees.edit', $c['id']) }}">Open committee</a>
          </div>
        </article>
      @endforeach
    </div>
  @else
    <div class="empty document-empty">
      <p><x-icon name="committees" /></p>
      <p>No committees configured.</p>
    </div>
  @endif
</div>
@endsection
