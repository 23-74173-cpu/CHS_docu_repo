<section class="document-results" id="documentResults" data-document-results aria-busy="false" tabindex="-1">
  <div class="document-results-progress" data-document-progress aria-hidden="true"><span></span></div>

  @if($hasFilters)
    <div class="chips document-filter-chips" aria-label="Active filters">
      @foreach($chips as $chip)
        <span class="chip">{{ $chip['label'] }}<a href="{{ $chip['url'] }}" aria-label="Remove filter {{ $chip['label'] }}"><x-icon name="x" /></a></span>
      @endforeach
    </div>
  @endif

  <div class="document-list-shell">
    <div class="document-list-head">
      <p class="list-count" role="status">{{ $documents->total() }} {{ \Illuminate\Support\Str::plural('document', $documents->total()) }}</p>
      <nav class="document-sort" aria-label="Sort documents">
        <span>Sort</span>
        <a href="{{ $sortUrl('title') }}" @if($sort === 'title') aria-current="true" @endif>Title{{ $arrow('title') }}</a>
        <a href="{{ $sortUrl('size') }}" @if($sort === 'size') aria-current="true" @endif>Size{{ $arrow('size') }}</a>
        <a href="{{ $sortUrl('created_at') }}" @if($sort === 'created_at') aria-current="true" @endif>Date{{ $arrow('created_at') }}</a>
      </nav>
    </div>

    @if($documents->count())
      <div class="document-list" data-document-grid>
        @foreach($documents as $doc)
          @php($myShare = $prefix === 'member' && $tab === 'shared' ? $doc->shares->firstWhere('committee_key', $activeCommittee) : null)
          @include('documents._card', [
            'doc' => $doc,
            'prefix' => $prefix,
            'committeeAbbr' => $committeeAbbr,
            'canShare' => $prefix === 'admin' || auth()->user()->can('share', $doc),
            'share' => $myShare,
          ])
        @endforeach
      </div>
      <div class="document-pagination">{{ $documents->links() }}</div>
    @else
      <div class="empty document-empty">
        <p><x-icon name="documents" /></p>
        @if($hasFilters)
          <p>No documents match your search or filters.</p>
          <p><a class="btn btn-quiet" href="{{ $resetUrl }}">Reset filters</a></p>
        @elseif($prefix === 'member' && $tab === 'shared')
          <p>No documents shared with your committee yet.</p>
        @elseif($prefix === 'member' && $tab === 'queue')
          <p>Nothing is waiting for your review or approval.</p>
        @elseif($prefix === 'member' && in_array($tab, ['draft', 'pending_review', 'pending_approval', 'revision_required', 'approved', 'rejected'], true))
          <p>No {{ strtolower(str_replace('_', ' ', $tab)) }} documents yet. Upload the first one.</p>
          <p><button type="button" class="btn btn-outline" data-open-modal="uploadModal"><x-icon name="upload" />Upload document</button></p>
        @else
          <p>No documents yet. Upload the first one.</p>
          <p><button type="button" class="btn btn-outline" data-open-modal="uploadModal"><x-icon name="upload" />Upload document</button></p>
        @endif
      </div>
    @endif
  </div>

  @foreach($documents as $doc)
    @include('documents._detail-modal', [
      'doc' => $doc,
      'prefix' => $prefix,
      'canShare' => $prefix === 'admin' || auth()->user()->can('share', $doc),
      'canEdit' => $prefix === 'admin' || auth()->user()->can('update', $doc),
      'canDelete' => $prefix === 'admin' || auth()->user()->can('delete', $doc),
      'showActivity' => $prefix === 'admin' || auth()->user()->belongsToCommittee($doc->committee_key),
       'shareOptions' => $prefix === 'admin'
         ? collect($otherCommittees)->reject(fn ($label, $id) => $id === $doc->committee_key)->all()
         : $otherCommittees,
       'executives' => $executives ?? collect(),
       'committeeAbbr' => $committeeAbbr,
    ])
  @endforeach
</section>
