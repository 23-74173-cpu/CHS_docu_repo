@extends('layouts.member')

@section('title', 'Requests')

@section('content')
<x-page-header title="Requests" subtitle="Ask other committees for access, or offer your documents." />

<div class="section-card">
  <h2>Incoming requests</h2>
  @if($incoming->count())
    <table>
      <thead><tr><th>Subject</th><th>From</th><th>Status</th><th></th></tr></thead>
      <tbody>
        @foreach($incoming as $req)
          <tr>
            <td><strong>{{ $req->subject }}</strong><div class="muted" style="font-size:.8rem">{{ $req->purpose }}</div></td>
            <td class="muted">{{ $req->from_committee_key }}</td>
            <td><span class="badge {{ $req->status === 'pending' ? '' : 'badge-muted' }}">{{ ucfirst($req->status) }}</span></td>
            <td style="white-space:nowrap">
              @if($req->isPending())
                <form method="POST" action="{{ route('member.requests.decide', $req) }}" style="display:inline"
                  data-confirm data-confirm-title="Decline request?" data-confirm-message="The requester sees “Declined” and your note." data-confirm-action="Decline" data-confirm-variant="danger">
                  @csrf
                  <input type="hidden" name="decision" value="decline" />
                  <button class="btn btn-small btn-danger" type="submit">Decline</button>
                </form>
              @elseif($req->status === 'declined')
                <span class="muted">Declined{{ $req->response_note ? ': '.$req->response_note : '' }}</span>
              @else
                <span class="muted">{{ ucfirst($req->status) }}</span>
              @endif
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
    <div style="margin-top:1rem">{{ $incoming->links() }}</div>
  @else
    <div class="empty">No incoming requests.</div>
  @endif
</div>

<div class="section-card">
  <h2>Outgoing requests</h2>
  @if($outgoing->count())
    <table>
      <thead><tr><th>Subject</th><th>To</th><th>Status</th><th></th></tr></thead>
      <tbody>
        @foreach($outgoing as $req)
          <tr>
            <td><strong>{{ $req->subject }}</strong></td>
            <td class="muted">{{ $req->to_committee_key }}</td>
            <td><span class="badge {{ $req->status === 'pending' ? '' : 'badge-muted' }}">{{ ucfirst($req->status) }}</span></td>
            <td>
              @if($req->isPending() && (int) $req->created_by === (int) auth()->id())
                <form method="POST" action="{{ route('member.requests.cancel', $req) }}"
                  data-confirm data-confirm-title="Cancel request?" data-confirm-message="The request is withdrawn." data-confirm-action="Cancel request" data-confirm-variant="danger">
                  @csrf
                  <button class="btn btn-small btn-danger" type="submit">Cancel</button>
                </form>
              @elseif($req->status === 'declined')
                <span class="muted">Declined{{ $req->response_note ? ': '.$req->response_note : '' }}</span>
              @else
                <span class="muted">{{ ucfirst($req->status) }}</span>
              @endif
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
    <div style="margin-top:1rem">{{ $outgoing->links() }}</div>
  @else
    <div class="empty">No outgoing requests.</div>
  @endif
</div>

<div class="section-card">
  <h2>Offers</h2>
  @if($offers->count())
    <table>
      <thead><tr><th>Subject</th><th>Direction</th><th>Status</th><th></th></tr></thead>
      <tbody>
        @foreach($offers as $req)
          <tr>
            <td><strong>{{ $req->subject }}</strong></td>
            <td class="muted">{{ $req->from_committee_key }} → {{ $req->to_committee_key }}</td>
            <td><span class="badge {{ $req->status === 'pending' ? '' : 'badge-muted' }}">{{ ucfirst($req->status) }}</span></td>
            <td style="white-space:nowrap">
              @if($req->isPending() && $req->to_committee_key === auth()->user()->committee_key)
                <form method="POST" action="{{ route('member.requests.decide', $req) }}" style="display:inline"
                  data-confirm data-confirm-title="Decline offer?" data-confirm-message="The offering committee sees “Declined” and your note." data-confirm-action="Decline" data-confirm-variant="danger">
                  @csrf
                  <input type="hidden" name="decision" value="decline" />
                  <button class="btn btn-small btn-danger" type="submit">Decline</button>
                </form>
              @elseif($req->status === 'declined')
                <span class="muted">Declined</span>
              @else
                <span class="muted">{{ ucfirst($req->status) }}</span>
              @endif
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
    <div style="margin-top:1rem">{{ $offers->links() }}</div>
  @else
    <div class="empty">No offers.</div>
  @endif
</div>
@endsection
