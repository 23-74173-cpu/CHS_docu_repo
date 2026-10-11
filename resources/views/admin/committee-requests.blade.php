@extends('layouts.admin')

@section('title', 'Committee requests')

@section('content')
<div class="stack">
  <x-page-header title="Committee requests" subtitle="Review CFIM, CHEAR, and CADS operational submissions." />
  @if(session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
  <div class="card">
    @forelse($requests as $request)
      <article style="padding:1rem 0;border-bottom:1px solid var(--line)">
        <div style="display:flex;justify-content:space-between;gap:1rem;flex-wrap:wrap"><strong>{{ strtoupper($request->committee_key) }} · {{ $request->subject }}</strong><span class="badge {{ $request->status === 'pending' ? '' : 'badge-muted' }}">{{ ucfirst($request->status) }}</span></div>
        <p class="muted">{{ $request->creator?->name ?? 'Former member' }} · {{ $request->created_at->diffForHumans() }}</p>
        <dl>@foreach($request->payload ?? [] as $key => $value) @if($key !== 'attachment')<div><dt class="muted">{{ str_replace('_', ' ', ucfirst($key)) }}</dt><dd>{{ $value }}</dd></div>@endif @endforeach</dl>
        @if(isset($request->payload['attachment']['path']))<p><a href="{{ route('admin.committee-requests.attachment', $request) }}">Download supporting document</a></p>@endif
        @if($request->isPending())<form method="POST" action="{{ route('admin.committee-requests.decide', $request) }}" class="actions">@csrf<button class="btn btn-primary" name="status" value="approved">Approve</button><button class="btn btn-danger" name="status" value="declined">Decline</button></form>@endif
        @if($request->committee_key === 'cads')<form method="POST" action="{{ route('admin.committee-requests.remarks.update', $request) }}" style="margin-top:1rem">@csrf @method('PUT')<label for="remarks-{{ $request->id }}">Secretariat-only remarks</label><textarea id="remarks-{{ $request->id }}" name="secretariat_remarks" maxlength="5000">{{ $request->secretariat_remarks }}</textarea><button class="btn btn-outline" type="submit">Save remarks</button></form>@endif
      </article>
    @empty
      <div class="empty"><p>No committee requests yet.</p></div>
    @endforelse
    {{ $requests->links() }}
  </div>
</div>
@endsection
