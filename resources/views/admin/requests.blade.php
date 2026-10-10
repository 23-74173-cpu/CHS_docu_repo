@extends('layouts.admin')

@section('title', 'Requests')

@section('content')
<x-page-header title="Requests" subtitle="Cross-committee access requests and offers. Admins may override any decision." />

<div class="card">
  @if($requests->count())
    <table>
      <thead><tr><th>Kind</th><th>Subject</th><th>From → To</th><th>Status</th><th></th></tr></thead>
      <tbody>
        @foreach($requests as $req)
          <tr>
            <td class="muted">{{ ucfirst($req->kind) }}</td>
            <td><strong>{{ $req->subject }}</strong></td>
            <td class="muted">{{ $req->from_committee_key }} → {{ $req->to_committee_key }}</td>
            <td><span class="badge {{ $req->status === 'pending' ? '' : 'badge-muted' }}">{{ ucfirst($req->status) }}</span></td>
            <td style="white-space:nowrap">
              @if($req->isPending())
                <form method="POST" action="{{ route('admin.requests.decide', $req) }}" style="display:inline"
                  data-confirm data-confirm-title="Decline as override?" data-confirm-message="Decided as administrator." data-confirm-action="Decline" data-confirm-variant="danger">
                  @csrf
                  <input type="hidden" name="decision" value="decline" />
                  <button class="btn btn-small btn-danger" type="submit">Decline</button>
                </form>
              @else
                <span class="muted">{{ ucfirst($req->status) }}</span>
              @endif
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
    <div style="margin-top:1rem">{{ $requests->links() }}</div>
  @else
    <div class="empty">No requests or offers.</div>
  @endif
</div>
@endsection
