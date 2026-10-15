@extends('layouts.admin')
@section('title', 'Council roster')
@section('content')
<div class="stack">
<x-page-header title="Council roster" subtitle="Guest eligibility uses this private email roster, not public directory titles. Save the same email and committee to update or deactivate an entry." />
<x-ui.card title="Save roster entry">
<form method="POST" action="{{ route('council-roster.store') }}" class="filter-grid" data-confirm data-confirm-title="Save roster entry?" data-confirm-action="Save entry">
@csrf
<div class="field span-2"><label for="roster-name">Name</label><input id="roster-name" type="text" name="name" value="{{ old('name') }}" required maxlength="120" /></div>
<div class="field"><label for="roster-email">Email</label><input id="roster-email" type="email" name="email" value="{{ old('email') }}" required maxlength="255" /></div>
<div class="field"><label for="roster-committee">Committee</label><select id="roster-committee" name="committee_key">@foreach(config('committees.operational') as $key => $committee)<option value="{{ $key }}">{{ $committee['abbr'] }}</option>@endforeach</select></div>
<div class="field"><label for="roster-active">Status</label><select id="roster-active" name="active"><option value="1">Active</option><option value="0">Inactive</option></select></div>
<button type="submit" class="btn btn-primary">Save entry</button>
</form>
</x-ui.card>
<x-ui.card title="Private roster">
@forelse($entries as $entry)
<div class="document-share-row"><strong>{{ $entry->name }}</strong><span>{{ $entry->email }}</span><span>{{ strtoupper($entry->committee_key) }} · {{ $entry->active ? 'Active' : 'Inactive' }}</span></div>
@empty <x-ui.empty-state title="No council roster entries yet." /> @endforelse
{{ $entries->links() }}
</x-ui.card>
</div>
@endsection
