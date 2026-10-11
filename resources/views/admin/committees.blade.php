@extends('layouts.admin')

@section('title', 'Committees')

@section('content')
<x-page-header title="Committees" subtitle="Edit rosters, officers, and public descriptions. Identifiers and display order stay fixed." />

<div class="card document-list-shell committee-index">
  <div class="document-list-head">
    <p class="list-count" role="status">{{ count($committees) }} {{ \Illuminate\Support\Str::plural('committee', count($committees)) }}</p>
  </div>
  @if(count($committees))
    <div class="committee-grid">
      @foreach($committees as $c)
        <article class="document-card">
          <div class="document-file" aria-hidden="true">
            <x-icon name="committees" />
            <span>{{ $c['abbr'] }}</span>
          </div>
          <div class="document-summary">
            <h2 class="document-title">{{ $c['name'] }}</h2>
            @if(!empty($c['blurb']))
              <p class="document-description">{{ \Illuminate\Support\Str::limit($c['blurb'], 120) }}</p>
            @endif
            <div class="document-labels">
              <span class="document-committee">{{ $c['abbr'] }}</span>
              <span class="document-status">{{ 1 + count($c['members'] ?? []) }} {{ \Illuminate\Support\Str::plural('person', 1 + count($c['members'] ?? [])) }}</span>
              <span class="document-status">{{ $c['form'] ? ucfirst($c['form']).' form' : 'No request form' }}</span>
            </div>
          </div>
          <dl class="document-meta">
            <div><dt>Roster</dt><dd>{{ 1 + count($c['members'] ?? []) }} people</dd></div>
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
