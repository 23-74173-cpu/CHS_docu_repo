@extends('layouts.member')

@section('title', 'Requests')

@section('content')
@php
  $tabQuery = fn ($t) => route('member.requests', array_merge(collect(request()->query())->except('page')->all(), ['tab' => $t]));
  $sort = request('sort', 'created_at');
  $dir = request('dir', 'desc') === 'asc' ? 'asc' : 'desc';
  $sortUrl = fn ($c) => request()->fullUrlWithQuery(['sort' => $c, 'dir' => ($sort === $c && $dir === 'desc') ? 'asc' : 'desc']);
  $arrow = fn ($c) => $sort === $c ? ($dir === 'asc' ? ' ↑' : ' ↓') : '';
  $baseQuery = fn ($except) => route('member.requests', collect(request()->query())->except($except)->all());
  $chips = [];
  if (request()->filled('q')) $chips[] = ['label' => 'Search: '.request('q'), 'url' => $baseQuery('q')];
  if (request()->filled('status')) $chips[] = ['label' => ucfirst(request('status')), 'url' => $baseQuery('status')];
  if (request()->filled('committee')) $chips[] = ['label' => $committeeAbbr[request('committee')] ?? request('committee'), 'url' => $baseQuery('committee')];
  if (request()->filled('date_from') || request()->filled('date_to')) $chips[] = ['label' => trim((request('date_from') ?? '…').' – '.(request('date_to') ?? '…')), 'url' => route('member.requests', collect(request()->query())->except(['date_from', 'date_to'])->all())];
  if (request()->boolean('mine')) $chips[] = ['label' => 'Mine only', 'url' => $baseQuery('mine')];
  if (request()->boolean('overdue')) $chips[] = ['label' => 'Overdue', 'url' => $baseQuery('overdue')];
  $hasFilters = $chips !== [];
@endphp
<div class="stack ui-stack">
<x-page-header title="Requests" subtitle="Ask other committees for access, or offer your documents.">
  <x-slot:titleAside>
    <x-request-workflow-help label="About requests">
      <p><strong>Incoming</strong> requests are for your committee to review. <strong>Outgoing</strong> shows document requests submitted by your committee. <strong>Offers</strong> lists document offers you can see, sent or received.</p>
      <p>For your own submissions across both workflows, open <a href="{{ route('member.my-requests') }}">My requests</a>.</p>
      <p>What happens next: the receiving committee reviews the request and may approve, decline, or ask for clarification. Approval shares only the selected documents; receipt confirmation remains a separate step when delivery requires it.</p>
    </x-request-workflow-help>
  </x-slot:titleAside>
</x-page-header>
<x-ui.connected label="Requests">
<x-ui.tabs label="Request tabs" data-link-tabs>
  <x-ui.tab :href="$tabQuery('incoming')" :active="$tab === 'incoming'" :badge="$tab === 'incoming' ? $requests->total() : null">Incoming</x-ui.tab>
  <x-ui.tab :href="$tabQuery('outgoing')" :active="$tab === 'outgoing'" :badge="$tab === 'outgoing' ? $requests->total() : null">Outgoing</x-ui.tab>
  <x-ui.tab :href="$tabQuery('offers')" :active="$tab === 'offers'" :badge="$tab === 'offers' ? $requests->total() : null">Offers</x-ui.tab>
</x-ui.tabs>
<x-ui.tab-panels class="results-panel results-panel--embedded">
<div class="page-search-source" data-page-search-source>
    <form method="GET" action="{{ route('member.requests') }}" class="header-search" role="search" aria-label="Search document requests" data-page-search data-header-search data-sync-target="[data-async-filter]">
      <input type="hidden" name="tab" value="{{ $tab }}" />
      @if(request()->boolean('overdue'))<input type="hidden" name="overdue" value="1" />@endif
      @foreach(request()->query() as $key => $value)@if(!in_array($key, ['q', 'page', 'tab', 'status', 'committee', 'date_from', 'date_to', 'mine', 'overdue'], true) && is_scalar($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}" />@endif @endforeach
      <label class="visually-hidden" for="member-request-search">Search document requests</label>
      <span class="search-wrap"><x-icon name="search" /><input id="member-request-search" type="search" name="q" value="{{ request('q') }}" placeholder="Search document requests" /></span>
    </form>
    <x-ui.list-view-toggle label="Request view" controls="member-requests" />
</div>

<x-ui.filter-card label="Filters" label-id="reqFiltersLabel" data-topbar-control>
  <form method="GET" action="{{ route('member.requests') }}" class="filter-grid" aria-labelledby="reqFiltersLabel" aria-controls="requestResults" data-async-filter data-fragment="request-results" data-results="[data-request-results]" data-label="Requests">
    <input type="hidden" name="tab" value="{{ $tab }}" />
    <input type="hidden" name="q" value="{{ request('q') }}" />
    <div class="field">
      <label for="status">Status</label>
      <select id="status" name="status">
        <option value="">All statuses</option>
        @foreach($statuses as $s)
          <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
        @endforeach
      </select>
    </div>
    <div class="field">
      <label for="committee">Other committee</label>
      <select id="committee" name="committee">
        <option value="">All committees</option>
        @foreach($committees as $id => $label)
          <option value="{{ $id }}" {{ request('committee') === $id ? 'selected' : '' }}>{{ $label }}</option>
        @endforeach
      </select>
    </div>
    <div class="field">
      <label for="date_from">From date</label>
      <input id="date_from" type="date" name="date_from" value="{{ request('date_from') }}" />
    </div>
    <div class="field">
      <label for="date_to">To date</label>
      <input id="date_to" type="date" name="date_to" value="{{ request('date_to') }}" />
    </div>
    <div class="field">
      <label for="mine" class="filter-check">
        <input id="mine" type="checkbox" name="mine" value="1" {{ request()->boolean('mine') ? 'checked' : '' }} /> Mine only
      </label>
    </div>
    <label class="filter-check"><input type="checkbox" name="overdue" value="1" @checked(request()->boolean('overdue')) /> Overdue only</label>
  </form>
</x-ui.filter-card>

<x-ui.lazy-section label="Request list" minHeight="10rem" loading-label="Loading requests…">
  @fragment('request-results')
    @include('requests._results', [
      'prefix' => 'member',
      'tab' => $tab,
      'resetUrl' => route('member.requests', ['tab' => $tab]),
    ])
  @endfragment
</x-ui.lazy-section>
</x-ui.tab-panels>
</x-ui.connected>
</div>

<x-modal id="newRequestModal" title="New request" panel-class="request-create-modal">
  <p class="muted" style="margin-bottom:1rem">Ask another committee for document access. They choose what to share, if anything.</p>
  <form class="request-create-form" method="POST" action="{{ route('member.requests.store') }}"
    data-confirm data-confirm-title="Send request?" data-confirm-message="The target committee can approve or decline." data-confirm-action="Send request" data-confirm-variant="default">
    @csrf
    <div class="field request-create-target">
      <label for="nr-to">Target committee</label>
      <select id="nr-to" name="to_committee_key" required>
        <option value="">Select a committee</option>
        @foreach($committees as $id => $label)
          <option value="{{ $id }}" {{ old('to_committee_key') === $id ? 'selected' : '' }}>{{ $label }}</option>
        @endforeach
      </select>
    </div>
    <div class="field request-create-type">
      <label for="nr-type">Requested item</label>
      <select id="nr-type" name="type" required data-request-type>
        <option value="document_access" {{ old('type', 'document_access') === 'document_access' ? 'selected' : '' }}>General document access</option>
        @foreach($requestTypes as $committeeKey => $options)
          @foreach($options as $type => $label)
            @if(!in_array($type, ['document_access', 'other'], true))
              <option value="{{ $type }}" data-target-committee="{{ $committeeKey }}" hidden disabled {{ old('type') === $type ? 'selected' : '' }}>{{ $label }}</option>
            @endif
          @endforeach
        @endforeach
        <option value="other" {{ old('type') === 'other' ? 'selected' : '' }}>Other</option>
      </select>
    </div>
    <div class="field request-create-description" data-request-other hidden>
      <label for="nr-requested-item">Requested item description</label>
      <input id="nr-requested-item" type="text" name="requested_item" value="{{ old('requested_item') }}" maxlength="160" data-character-count placeholder="Describe the document or form" />
      @error('requested_item')<p class="muted" role="alert" style="color:var(--danger)">{{ $message }}</p>@enderror
    </div>
    <div class="field request-create-subject">
      <label for="nr-subject">Subject</label>
      <input id="nr-subject" type="text" name="subject" value="{{ old('subject') }}" required maxlength="160" data-character-count placeholder="Q3 budget figures" />
    </div>
    <div class="field request-create-document"><label for="nr-known-document">Specific known document (optional)</label><select id="nr-known-document" name="requested_document_id"><option value="">Describe the request without choosing a document</option>
    @foreach($knownDocuments as $known)<option value="{{ $known->id }}">{{ strtoupper($known->committee_key) }} · {{ $known->title }}</option>@endforeach
    </select><p class="muted">Only approved, non-restricted documents already accessible to your acting committee are listed. Match the target committee, or use free text for unknown documents.</p></div>
    <div class="field request-create-purpose">
      <label for="nr-purpose">Purpose</label>
      <textarea id="nr-purpose" name="purpose" required maxlength="2000" data-character-count placeholder="Why do you need access?">{{ old('purpose') }}</textarea>
    </div>
    <div class="field request-create-reference">
      <label for="nr-ref">Reference number (optional)</label>
      <input id="nr-ref" type="text" name="reference_no" value="{{ old('reference_no') }}" maxlength="60" data-character-count />
    </div>
    <div class="field request-create-due"><label for="nr-due">Requested by date (optional, PHT)</label><input id="nr-due" type="date" name="due_at" value="{{ old('due_at') }}" /></div>
    <div class="uim-modal-foot request-create-footer">
      <button type="button" class="btn btn-quiet" data-close-modal>Cancel</button>
      <button type="submit" class="btn btn-primary">Send request</button>
    </div>
  </form>
</x-modal>

<script nonce="{{ request()->attributes->get('csp_nonce') }}">
(() => {
  const target = document.getElementById('nr-to');
  const type = document.querySelector('[data-request-type]');
  const other = document.querySelector('[data-request-other]');
  const custom = document.getElementById('nr-requested-item');
  if (!target || !type || !other || !custom) return;
  const sync = () => {
    const targetKey = target.value;
    let selectedVisible = false;
    type.querySelectorAll('[data-target-committee]').forEach((option) => {
      const visible = option.dataset.targetCommittee === targetKey;
      option.hidden = !visible;
      option.disabled = !visible;
      if (visible && option.selected) selectedVisible = true;
    });
    if (!selectedVisible && type.value !== 'document_access' && type.value !== 'other') {
      type.value = 'document_access';
    }
    const isOther = type.value === 'other';
    other.hidden = !isOther;
    custom.required = isOther;
  };
  target.addEventListener('change', sync);
  type.addEventListener('change', sync);
  sync();
})();
</script>

{{-- Page-scoped floating actions (owner request, 11 November): same gates as before. --}}
@push('quick-actions')
  @can('createRequest', \App\Models\DocumentRequest::class)
    <button type="button" class="qa-item" data-open-modal="newRequestModal"><x-icon name="plus" /><span>New request</span></button>
  @endcan
  @can('createOffer', \App\Models\DocumentRequest::class)
    <a class="qa-item" href="{{ route('member.documents') }}"><x-icon name="share" /><span>New offer</span></a>
  @endcan
@endpush
<x-quick-actions />
@endsection
