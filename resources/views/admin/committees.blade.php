@extends('layouts.admin')

@section('title', 'Committees')

@section('content')
<x-page-header title="Committees" subtitle="Edit names, descriptions, officers, and members. Committee order and identifiers are fixed." />

<div class="card">
  <table>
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
          <td><a href="{{ route('admin.committees.edit', $c['id']) }}">Edit</a></td>
        </tr>
      @endforeach
    </tbody>
  </table>
</div>
@endsection
