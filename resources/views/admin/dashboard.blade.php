@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
<div class="topbar">
  <div>
    <h1>Dashboard</h1>
    <p class="muted">Edit in drafts, review with preview, publish when ready. The live site only changes on publish.</p>
  </div>
</div>

<div class="card">
  <div class="topbar">
    <strong>Publishing</strong>
    <div class="actions" style="margin-top:0">
      <a class="btn btn-quiet" href="{{ route('admin.preview') }}" target="_blank" rel="noopener">Preview draft</a>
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
  <table>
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
  </table>
</div>

<div class="card">
  <strong>Manage</strong>
  <div class="actions">
    <a class="btn btn-outline" href="{{ route('admin.content') }}">Site content</a>
    <a class="btn btn-outline" href="{{ route('admin.committees') }}">Committees</a>
    <a class="btn btn-outline" href="{{ route('admin.members') }}">Member accounts</a>
  </div>
</div>
@endsection
