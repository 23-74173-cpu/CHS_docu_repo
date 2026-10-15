@props(['user', 'assignments', 'committeeAbbr'])

<article {{ $attributes->merge(['class' => 'card member-card']) }}>
  <div class="member-card-top">
    <x-avatar :user="$user" size="md" />
    <div class="member-card-identity">
      <h3 class="member-card-name" id="member-{{ $user->id }}-name" title="{{ $user->name }}">{{ $user->name }}</h3>
      <p class="member-card-email">{{ $user->email }}</p>
    </div>
    <div class="member-card-side">
      <a class="btn btn-ghost member-card-edit" href="{{ route('admin.members.edit', $user) }}" aria-label="Edit {{ $user->name }}"><x-icon name="edit" />Edit</a>
      <div class="member-card-assignments">
        @forelse($assignments->take(3) as $assignment)
          <span class="badge">{{ $committeeAbbr[$assignment->committee_key] ?? $assignment->committee_key }} · {{ $assignment->position }}</span>
        @empty
          <span class="badge badge-muted">Unassigned</span>
        @endforelse
        @if($assignments->count() > 3)
          <span class="badge badge-muted" title="{{ $assignments->skip(3)->map(fn ($assignment) => ($committeeAbbr[$assignment->committee_key] ?? $assignment->committee_key).' · '.$assignment->position)->join(', ') }}">+{{ $assignments->count() - 3 }}</span>
        @endif
      </div>
    </div>
  </div>
</article>
