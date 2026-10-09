@extends('layouts.admin')

@section('title', 'Documents')

@section('content')
<x-page-header title="Documents" subtitle="Every committee document. Upload on behalf of any committee, manage shares, and audit activity.">
  <x-slot:actions>
    <button type="button" class="btn btn-primary" data-open-modal="uploadModal"><x-icon name="upload" />Upload document</button>
  </x-slot:actions>
</x-page-header>

<form method="GET" action="{{ route('admin.documents') }}" class="toolbar" role="search" aria-label="Search documents">
  <div class="field">
    <label for="q">Search title or description</label>
    <input id="q" type="search" name="q" value="{{ request('q') }}" placeholder="Report, budget, minutes" />
  </div>
  <div class="field field-fixed">
    <label for="committee">Committee</label>
    <select id="committee" name="committee">
      <option value="">All committees</option>
      @foreach($committees as $id => $label)
        <option value="{{ $id }}" {{ request('committee') === $id ? 'selected' : '' }}>{{ $label }}</option>
      @endforeach
    </select>
  </div>
  <div class="field field-fixed">
    <label for="type">Type</label>
    <select id="type" name="type">
      <option value="">All types</option>
      @foreach($typeKinds as $kind => $label)
        <option value="{{ $kind }}" {{ request('type') === $kind ? 'selected' : '' }}>{{ $label }}</option>
      @endforeach
    </select>
  </div>
  <div class="field field-fixed">
    <label for="uploader">Uploader</label>
    <select id="uploader" name="uploader">
      <option value="">Anyone</option>
      @foreach($uploaders as $u)
        <option value="{{ $u->id }}" {{ (string) request('uploader') === (string) $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
      @endforeach
    </select>
  </div>
  <div class="field-fixed actions" style="margin-top:0">
    <button class="btn btn-outline" type="submit"><x-icon name="search" />Filter</button>
    @if(request('q') || request('committee') || request('type') || request('uploader'))
      <a class="btn btn-quiet" href="{{ route('admin.documents') }}">Clear</a>
    @endif
  </div>
</form>

<div class="card">
  <table>
    <thead>
      <tr><th>File</th><th>Title</th><th>Committee</th><th>Uploader</th><th>Size</th><th>Date</th><th><span style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0)">Actions</span></th></tr>
    </thead>
    <tbody>
      @forelse($documents as $doc)
        <tr>
          <td><span class="badge badge-muted">{{ strtoupper($doc->extension()) }}</span></td>
          <td>
            <strong>{{ $doc->title }}</strong>
            @if($doc->description)<div class="muted" style="font-size:.8rem">{{ \Illuminate\Support\Str::limit($doc->description, 80) }}</div>@endif
          </td>
          <td><span class="badge">{{ $committees[$doc->committee_key] ?? $doc->committee_key }}</span></td>
          <td>
            <span style="display:inline-flex;gap:.5rem;align-items:center">
              @if($doc->uploader)<x-avatar :user="$doc->uploader" size="sm" />@endif
              <span class="muted">{{ $doc->uploaderName() }}</span>
            </span>
          </td>
          <td class="muted">{{ $doc->formatted_size }}</td>
          <td class="muted">{{ $doc->created_at->diffForHumans() }}</td>
          <td style="white-space:nowrap">
            <button type="button" class="btn btn-quiet btn-small btn" data-open-modal="docModal-{{ $doc->id }}">Details</button>
            <a class="btn btn-outline btn-small btn" href="{{ route('admin.documents.download', $doc) }}">Download</a>
          </td>
        </tr>
      @empty
        <tr><td colspan="7"><div class="empty">No documents found. Try clearing the filters.</div></td></tr>
      @endforelse
    </tbody>
  </table>
  <div style="margin-top:1rem">{{ $documents->links() }}</div>
</div>

@foreach($documents as $doc)
  @include('documents._detail-modal', [
    'doc' => $doc,
    'prefix' => 'admin',
    'canShare' => true,
    'canEdit' => true,
    'canDelete' => true,
    'showActivity' => true,
    'shareOptions' => collect($otherCommittees)->reject(fn ($label, $id) => $id === $doc->committee_key)->all(),
    'committeeAbbr' => collect($committees)->mapWithKeys(fn ($label, $id) => [$id => explode(' — ', $label)[0]])->all(),
  ])
@endforeach

@include('documents._upload-modal', [
  'uploadAction' => route('admin.documents.store'),
  'showCommitteeSelect' => true,
  'committees' => $committees,
  'accept' => '.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.csv,.txt,.png,.jpg,.jpeg,.webp,.zip',
  'acceptHint' => 'PDF, Office, images, text, or ZIP',
  'maxKb' => config('documents.max_kb'),
  'maxMb' => (int) round(config('documents.max_kb') / 1024),
])
@endsection
