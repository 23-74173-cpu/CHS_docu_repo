@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
<x-page-header title="Admin workspace" subtitle="Keep the public site, committee records, and shared documents moving in one place." />

<div class="stat-grid" aria-label="Workspace totals">
  <a class="stat-tile" href="{{ route('admin.documents') }}"><strong>{{ $documentCount }}</strong><span>Documents managed</span></a>
  <a class="stat-tile" href="{{ route('admin.members') }}"><strong>{{ $memberCount }}</strong><span>Member accounts</span></a>
  <a class="stat-tile" href="{{ route('admin.committees') }}"><strong>{{ $committeeCount }}</strong><span>Committees</span></a>
</div>

<div class="card">
  <div class="card-header">
    <div><span class="section-kicker">Release desk</span><h2>Publishing</h2><p class="muted">Drafts stay private until you explicitly publish them.</p></div>
    <div class="form-actions" style="margin-top:0">
      <a class="btn btn-quiet" href="{{ route('admin.preview') }}">Preview draft</a>
      <form method="POST" action="{{ route('admin.publish') }}" class="inline-form"
        data-confirm
        data-confirm-title="Publish to the live site?"
        data-confirm-message="All draft changes become visible to everyone on the public site."
        data-confirm-action="Publish"
        data-confirm-variant="default">
        @csrf
        <button class="btn btn-primary" type="submit" {{ $changed === 0 ? 'disabled style=opacity:.5' : '' }}>Publish{{ $changed > 0 ? " ($changed)" : '' }}</button>
      </form>
    </div>
  </div>
  <div class="table-scroll"><table>
    <thead>
      <tr><th>Section</th><th>Status</th><th>Last edit</th><th>Last publish</th><th></th></tr>
    </thead>
    <tbody>
      @foreach($rows as $row)
        <tr>
          <td>{{ $row['label'] }}</td>
          <td>
            @if($row['status'] === 'published')
              <span class="pill pill-published">Published</span>
            @elseif($row['status'] === 'changed')
              <span class="pill pill-changed">Draft changes</span>
            @else
              <span class="pill">Not published yet</span>
            @endif
          </td>
          <td class="muted">{{ $row['updated_by'] ? $row['updated_by'].' · '.$row['updated_at']->diffForHumans() : 'None yet' }}</td>
          <td class="muted">{{ $row['published_by'] ? $row['published_by'].' · '.$row['published_at']->diffForHumans() : 'None yet' }}</td>
          <td>
            @if(in_array($row['key'], ['council', 'leaders', 'footer', 'navigation']))
              <a href="{{ route('admin.content') }}">Edit</a>
            @else
              <a href="{{ route('admin.committees') }}">Edit</a>
            @endif
          </td>
        </tr>
      @endforeach
    </tbody>
  </table></div>
</div>

<div class="card">
  <div class="card-header"><div><span class="section-kicker">Shortcuts</span><h2>Manage</h2></div></div>
  <div class="form-actions">
    <a class="btn btn-outline" href="{{ route('admin.content') }}">Site content</a>
    <a class="btn btn-outline" href="{{ route('admin.committees') }}">Committees</a>
    <a class="btn btn-outline" href="{{ route('admin.members') }}">Member accounts</a>
  </div>
</div>
@endsection
