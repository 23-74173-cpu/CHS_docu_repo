@extends(auth()->user()->isAdmin() ? 'layouts.admin' : 'layouts.member')
@section('title', 'Guest Requests')
@section('content')
<div class="stack ui-stack">
<x-page-header title="Guest Requests" subtitle="Google Forms / Guest · Private committee queue. Unverified requester email must be confirmed before document delivery." />
<x-ui.filter-card label="Guest request filters" label-id="guest-filter-label">
<form method="GET" action="{{ route('guest-requests.index') }}" class="filter-grid" role="search" aria-labelledby="guest-filter-label">
<div class="field span-2"><label for="guest-reference">UIM reference</label><span class="search-wrap"><x-icon name="search" /><input id="guest-reference" type="search" name="q" value="{{ request('q') }}" placeholder="Full UIM reference" /></span></div>
<div class="field"><label for="guest-status">Status</label><select id="guest-status" name="status"><option value="">All statuses</option>@foreach(['pending_review','pending_approval','approved','corrections_requested','rejected'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>@endforeach</select></div>
<div class="filter-actions">
<a class="btn btn-quiet" href="{{ route('guest-requests.index') }}">Reset</a>
<button class="btn btn-primary" type="submit"><x-icon name="search" />Filter</button>
</div>
</form>
</x-ui.filter-card>
@forelse($requests as $guest)
<x-ui.card :title="$guest->reference">
<div class="ui-toolbar"><span class="badge">{{ strtoupper($guest->committee_key) }}</span><span class="badge">{{ ucfirst(str_replace('_', ' ', $guest->status)) }}</span><span class="badge">{{ $guest->eligibility_status === 'verified' ? 'Verified council member' : ($guest->eligibility_status === 'officer_confirmed' ? 'Officer confirmed' : 'Unverified') }}</span></div>
<p>{{ $guest->requester_name }} · {!! str_replace(['@', '.'], ['@<wbr>', '.<wbr>'], e($guest->requester_email)) !!}</p><p class="muted">{{ $guest->request_type }} · {{ $guest->attachments->count() ? $guest->attachments->count().' '.\Illuminate\Support\Str::plural('attachment', $guest->attachments->count()) : 'No attachments' }} · {{ $guest->source }} · {{ $guest->submitted_at->format('M j, Y H:i') }}</p>
<details><summary class="btn btn-small btn-outline">Review details and history</summary>
<div class="stack" style="margin-top:1rem">
<p>{{ $guest->request_type }}: {{ $guest->details }}</p>
@forelse($guest->attachments as $attachment)
<p>{{ $attachment->name }} · @if($attachment->status === 'available')<a href="{{ route('guest-requests.attachment', [$guest, $attachment]) }}">Download private attachment</a>@else <span class="muted">Attachment unavailable</span> @endif</p>
@empty
<p class="muted">No attachments were submitted with this request.</p>
@endforelse
@foreach(['claim' => 'Claim review', 'forward' => 'Forward for approval', 'approve' => 'Approve', 'corrections' => 'Request corrections', 'reject' => 'Reject'] as $action => $label)
@can($action, $guest)
<form method="POST" action="{{ route('guest-requests.transition', $guest) }}" class="stack" data-confirm data-confirm-title="{{ $label }}?" data-confirm-action="{{ $label }}" data-confirm-variant="{{ $action === 'reject' ? 'danger' : ($action === 'corrections' ? 'warning' : 'default') }}">
@csrf <input type="hidden" name="action" value="{{ $action }}" />
@if($action !== 'claim')<div class="field"><label for="notes-{{ $guest->id }}-{{ $action }}">Decision notes (required)</label><textarea id="notes-{{ $guest->id }}-{{ $action }}" name="notes" required maxlength="5000"></textarea></div>@endif
@if($action === 'forward')<div class="field"><label for="approver-{{ $guest->id }}">Facilitating Officer</label><select id="approver-{{ $guest->id }}" name="approval_assignee_id" required><option value="">Select an approver</option>@foreach($approvers[$guest->committee_key] ?? [] as $approver)<option value="{{ $approver['id'] }}">{{ $approver['name'] }}</option>@endforeach</select></div>@endif
<button type="submit" class="btn {{ $action === 'reject' ? 'btn-danger' : 'btn-primary' }}">{{ $label }}</button>
</form>
@endcan
@endforeach
@can('confirmEmail', $guest)
@if(! $guest->deliveryEligible())
<form method="POST" action="{{ route('guest-requests.confirm-email', $guest) }}" class="stack" data-confirm data-confirm-title="Confirm requester email?" data-confirm-action="Record confirmation" data-confirm-variant="warning">
@csrf
<div class="field"><label for="confirm-email-{{ $guest->id }}">Re-enter the requester email</label><input id="confirm-email-{{ $guest->id }}" type="email" name="email" required /></div>
<div class="field"><label for="confirm-notes-{{ $guest->id }}">How was the recipient verified?</label><textarea id="confirm-notes-{{ $guest->id }}" name="notes" required maxlength="5000"></textarea></div>
<button class="btn btn-outline" type="submit">Record confirmation</button>
</form>
@endif
@endcan
@can('deliver', $guest)
@if($guest->deliveryEligible())
<form method="POST" action="{{ route('guest-requests.deliver', $guest) }}" class="stack" data-confirm data-confirm-title="Queue document delivery?" data-confirm-message="A private expiring link is emailed to the verified requester address." data-confirm-action="Queue delivery" data-confirm-variant="default">
@csrf
<div class="field"><label for="deliver-doc-{{ $guest->id }}">Approved committee document</label><select id="deliver-doc-{{ $guest->id }}" name="document_id" required><option value="">Select a document</option>@foreach($documents[$guest->committee_key] ?? [] as $document)<option value="{{ $document->id }}">{{ $document->title }}</option>@endforeach</select></div>
<button type="submit" class="btn btn-primary">Queue delivery</button>
</form>
@if($guest->deliveryAttempts->count())
<p class="muted">Delivery attempts</p>
<ol class="document-activity-list">
@foreach($guest->deliveryAttempts as $attempt)<li><span class="document-activity-marker" aria-hidden="true"></span><div><strong>{{ ucfirst($attempt->status) }}</strong><p>{{ ($attempt->sent_at ?? $attempt->failed_at ?? $attempt->queued_at)?->format('M j, Y H:i') }}@if($attempt->error_message) · {{ $attempt->error_message }}@endif</p></div></li>@endforeach
</ol>
@endif
@foreach($guest->deliveryAttempts->where('status', 'failed') as $failed)
<form method="POST" action="{{ route('guest-requests.deliver', $guest) }}" class="stack" data-confirm data-confirm-title="Retry failed delivery?" data-confirm-action="Retry delivery" data-confirm-variant="warning">
@csrf
<input type="hidden" name="document_id" value="{{ $failed->grant->document_id }}" />
<input type="hidden" name="retry_attempt_id" value="{{ $failed->id }}" />
<button type="submit" class="btn btn-outline">Retry failed delivery (attempt {{ $failed->id }})</button>
</form>
@endforeach
@else
<p class="muted">Delivery unlocks after requester email verification.</p>
@endif
@endcan
<ol class="document-activity-list">
@forelse($guest->activities as $activity)<li><div><strong>{{ ucfirst(str_replace('_', ' ', $activity->action)) }}</strong><p>{{ $activity->actor?->name ?? 'Google Forms import' }} · {{ $activity->created_at->format('M j, Y H:i') }} · {{ $activity->from_status }} → {{ $activity->to_status }}</p><p>{{ $activity->notes }}</p></div></li>@empty<li class="muted">No activity recorded yet.</li>@endforelse
</ol>
</div></details>
</x-ui.card>
@empty
<x-ui.empty-state title="No guest requests match these filters.">
<p style="margin-top:.75rem"><a class="btn btn-quiet" href="{{ route('guest-requests.index') }}">Reset filters</a></p>
</x-ui.empty-state>
@endforelse
{{ $requests->links() }}
</div>
@endsection
