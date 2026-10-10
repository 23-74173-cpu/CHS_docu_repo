@extends('layouts.admin')

@section('title', 'Committees')

@section('content')
<x-page-header title="Committees" subtitle="Edit rosters, officers, and public descriptions. Identifiers and display order stay fixed." />

<div class="card">
  <div class="card-header"><div><span class="section-kicker">Roster directory</span><h2>All committees</h2></div><span class="badge badge-muted">{{ count($committees) }} total</span></div>
  <div class="table-scroll"><table>
    <thead>
      <tr><th>Abbr</th><th>Name</th><th>Roster</th><th>Request form</th><th></th></tr>
    </thead>
    <tbody>
      @foreach($committees as $c)
        <tr>
          <td><strong>{{ $c['abbr'] }}</strong></td>
          <td>{{ $c['name'] }}</td>
          <td class="muted">{{ 1 + count($c['members'] ?? []) }} people</td>
          <td class="muted">{{ $c['form'] ?? 'None' }}</td>
          <td><a class="btn btn-small btn-outline" href="{{ route('admin.committees.edit', $c['id']) }}">Open committee</a></td>
        </tr>
      @endforeach
    </tbody>
  </table></div>
</div>
@endsection
