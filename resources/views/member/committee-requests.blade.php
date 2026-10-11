@extends(auth()->user()->isAdmin() ? 'layouts.admin' : 'layouts.member')

@section('title', 'Committee requests')

@section('content')
<div class="stack">
  <x-page-header title="Committee requests" subtitle="Operational submissions routed to CFIM, CHEAR, and CADS." />
  @if(session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
  <div class="actions">
    <a class="btn btn-primary" href="{{ route('member.committee-requests.create', 'cfim') }}">CFIM request</a>
    <a class="btn btn-outline" href="{{ route('member.committee-requests.create', 'chear') }}">CHEAR request</a>
    <a class="btn btn-outline" href="{{ route('member.committee-requests.create', 'cads') }}">CADS submission</a>
  </div>
  <div class="card">
    @forelse($requests as $request)
      <article style="padding:1rem 0;border-bottom:1px solid var(--line)">
        <div style="display:flex;justify-content:space-between;gap:1rem;flex-wrap:wrap"><strong>{{ strtoupper($request->committee_key) }} · {{ $request->subject }}</strong><span class="badge {{ $request->status === 'pending' ? '' : 'badge-muted' }}">{{ ucfirst($request->status) }}</span></div>
        <p class="muted" style="margin:.4rem 0">Submitted by {{ $request->creator?->name ?? 'Former member' }} · {{ $request->created_at->diffForHumans() }}</p>
        @if(isset($request->payload['attachment']['path']))<p><a href="{{ route('member.committee-requests.attachment', $request) }}">Download supporting document</a></p>@endif
        @if($request->response_note)<p>{{ $request->response_note }}</p>@endif
        @if($request->isPending() && auth()->user()->belongsToCommittee($request->committee_key) && (int) $request->created_by !== (int) auth()->id())
          <form method="POST" action="{{ route('member.committee-requests.decide', $request) }}" class="actions" style="margin-top:.75rem">@csrf<input type="hidden" name="status" value="approved" /><button class="btn btn-primary" type="submit">Approve</button><button class="btn btn-danger" type="submit" name="status" value="declined">Decline</button></form>
        @endif
      </article>
    @empty
      <div class="empty"><p>No committee requests are visible to this account.</p></div>
    @endforelse
    {{ $requests->links() }}
  </div>
</div>
@endsection
