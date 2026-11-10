@props(['assignments', 'committeeAbbr', 'leadershipPositions', 'part' => 'combined'])
<div class="member-table-assignments" aria-label="Active committee assignments">
  @forelse($assignments->take(3) as $assignment)
    @php($badgeTone = in_array($assignment->position, $leadershipPositions, true) ? 'is-leadership' : ($assignment->position === 'Member' ? 'is-member' : 'is-other'))
    @if($part === 'card')
      {{-- Card variant: committee first, then the responsibility held in it. --}}
      <span class="member-assignment member-assignment--card">
        <strong class="member-assignment-committee">{{ $committeeAbbr[$assignment->committee_key] ?? $assignment->committee_key }}<span class="member-assignment-sep" aria-hidden="true">&nbsp;·</span></strong>
        <span class="member-assignment-role"><span class="member-assignment-badge {{ $badgeTone }}">{{ $assignment->position }}</span></span>
      </span>
      @continue
    @endif
    <span class="member-assignment">
      @if($part !== 'committees')<span class="member-assignment-badge {{ $badgeTone }}">{{ $assignment->position }}</span>@endif
      @if($part === 'combined')<small>{{ $committeeAbbr[$assignment->committee_key] ?? $assignment->committee_key }}</small>
      @elseif($part === 'committees')<span>{{ $committeeAbbr[$assignment->committee_key] ?? $assignment->committee_key }}</span>@endif
    </span>
  @empty
    @if($part === 'committees')<span>—</span>@else<span class="member-unassigned-badge"><x-icon name="user-x" />Unassigned</span>@endif
  @endforelse
  @if($assignments->count() > 3)
    <details class="member-assignment-more">
      <summary>{{ $assignments->count() - 3 }} more {{ \Illuminate\Support\Str::plural('assignment', $assignments->count() - 3) }}</summary>
      <ul>
        @foreach($assignments->skip(3) as $assignment)
          <li>{{ $assignment->position }} · {{ $committeeAbbr[$assignment->committee_key] ?? $assignment->committee_key }}</li>
        @endforeach
      </ul>
    </details>
  @endif
</div>
