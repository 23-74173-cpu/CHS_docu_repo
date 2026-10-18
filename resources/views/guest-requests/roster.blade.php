@extends('layouts.admin')
@section('title', 'Council roster')
@section('content')
<div class="stack ui-stack admin-redesign">
<x-page-header title="Council roster" subtitle="Guest eligibility uses this private email roster, not public directory titles. Save the same email and committee to update or deactivate an entry." />
<x-ui.card kicker="Guest eligibility" title="Save roster entry" subtitle="Use the same email and committee to update an existing entry.">
<form method="POST" action="{{ route('council-roster.store') }}" class="filter-grid filter-grid-3" data-confirm data-confirm-title="Save roster entry?" data-confirm-action="Save entry">
@csrf
<div class="field span-2"><label for="roster-name">Name</label><input id="roster-name" type="text" name="name" value="{{ old('name') }}" required maxlength="120" /></div>
<div class="field"><label for="roster-email">Email</label><input id="roster-email" type="email" name="email" value="{{ old('email') }}" required maxlength="255" /></div>
<div class="field"><label for="roster-committee">Committee</label><select id="roster-committee" name="committee_key">@foreach(config('committees.operational') as $key => $committee)<option value="{{ $key }}">{{ $committee['abbr'] }}</option>@endforeach</select></div>
<div class="field"><label for="roster-active">Status</label><select id="roster-active" name="active"><option value="1">Active</option><option value="0">Inactive</option></select></div>
<button type="submit" class="btn btn-primary">Save entry</button>
</form>
</x-ui.card>
<x-ui.table-card kicker="Private records" title="Council roster" subtitle="Roster details are visible only to authorized administrators.">
@forelse($entries as $entry)
@if($loop->first)<div class="table-scroll roster-table-scroll"><table class="roster-table"><thead><tr><th scope="col">Member</th><th scope="col">Email</th><th scope="col">Committee</th><th scope="col">Status</th></tr></thead><tbody>@endif
<tr><td data-label="Member"><strong>{{ $entry->name }}</strong></td><td data-label="Email">{{ $entry->email }}</td><td data-label="Committee">{{ strtoupper($entry->committee_key) }}</td><td data-label="Status"><span class="roster-state {{ $entry->active ? 'is-active' : 'is-inactive' }}">{{ $entry->active ? 'Active' : 'Inactive' }}</span></td></tr>
@if($loop->last)</tbody></table></div>@endif
@empty <x-ui.empty-state icon="members" title="No council roster entries yet." description="Add a roster entry above to allow guest eligibility checks." /> @endforelse
{{ $entries->links() }}
</x-ui.table-card>
</div>
@endsection
