@extends('layouts.member')

@section('title', 'Documents')

@section('content')
<x-page-header title="Documents" subtitle="Files owned by your committee and files shared with you.">
  <x-slot:actions>
    <button type="button" class="btn btn-primary" data-open-modal="uploadModal"><x-icon name="upload" />Upload document</button>
  </x-slot:actions>
</x-page-header>

@if(!auth()->user()->committee_key)
  <div class="empty">Your account is not assigned to a committee yet, so there are no documents to show. Document access unlocks after an administrator assigns you.</div>
@else
  <nav class="actions" aria-label="Document tabs" style="margin-top:0;margin-bottom:1rem">
    <a class="btn {{ $tab === 'owned' ? 'btn-primary' : 'btn-quiet' }}" href="{{ route('member.documents', ['tab' => 'owned']) }}">My committee</a>
    <a class="btn {{ $tab === 'shared' ? 'btn-primary' : 'btn-quiet' }}" href="{{ route('member.documents', ['tab' => 'shared']) }}">Shared with us</a>
  </nav>

  <form method="GET" action="{{ route('member.documents') }}" class="toolbar" role="search" aria-label="Search documents">
    <input type="hidden" name="tab" value="{{ $tab }}" />
    <div class="field">
      <label for="q">Search title or description</label>
      <input id="q" type="search" name="q" value="{{ request('q') }}" placeholder="Report, budget, minutes" />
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
    <div class="field-fixed actions" style="margin-top:0">
      <button class="btn btn-outline" type="submit"><x-icon name="search" />Filter</button>
      @if(request('q') || request('type'))
        <a class="btn btn-quiet" href="{{ route('member.documents', ['tab' => $tab]) }}">Clear</a>
      @endif
    </div>
  </form>

  <div class="card">
    <table>
      <thead>
        <tr><th>File</th><th>Title</th><th>Uploader</th><th>Size</th><th>Date</th><th><span style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0)">Actions</span></th></tr>
      </thead>
      <tbody>
        @forelse($documents as $doc)
          @php($myShare = $doc->shares->firstWhere('committee_key', auth()->user()->committee_key))
          <tr>
            <td><span class="badge badge-muted">{{ strtoupper($doc->extension()) }}</span></td>
            <td>
              <strong>{{ $doc->title }}</strong>
              @if($doc->description)<div class="muted" style="font-size:.8rem">{{ \Illuminate\Support\Str::limit($doc->description, 80) }}</div>@endif
              @if($tab === 'shared' && $myShare)
                <div class="muted" style="font-size:.8rem">From {{ $committeeAbbr[$doc->committee_key] ?? $doc->committee_key }} · {{ $myShare->created_at->diffForHumans() }}@if($myShare->note) — “{{ $myShare->note }}”@endif</div>
              @endif
            </td>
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
              <a class="btn btn-outline btn-small btn" href="{{ route('member.documents.download', $doc) }}">Download</a>
            </td>
          </tr>
        @empty
          <tr><td colspan="6"><div class="empty">{{ $tab === 'shared' ? 'No documents shared with your committee yet.' : 'No documents in your committee yet. Upload the first one.' }}</div></td></tr>
        @endforelse
      </tbody>
    </table>
    <div style="margin-top:1rem">{{ $documents->links() }}</div>
  </div>

  @foreach($documents as $doc)
    @include('documents._detail-modal', [
      'doc' => $doc,
      'prefix' => 'member',
      'canShare' => auth()->user()->can('share', $doc),
      'canEdit' => auth()->user()->can('update', $doc),
      'canDelete' => auth()->user()->can('delete', $doc),
      'showActivity' => $doc->committee_key === auth()->user()->committee_key,
      'shareOptions' => $otherCommittees,
      'committeeAbbr' => $committeeAbbr,
    ])
  @endforeach

  @include('documents._upload-modal', [
    'uploadAction' => route('member.documents.store'),
    'showCommitteeSelect' => false,
    'committees' => [],
    'accept' => '.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.csv,.txt,.png,.jpg,.jpeg,.webp,.zip',
    'acceptHint' => 'PDF, Office, images, text, or ZIP',
    'maxKb' => config('documents.max_kb'),
    'maxMb' => (int) round(config('documents.max_kb') / 1024),
  ])
@endif
@endsection
