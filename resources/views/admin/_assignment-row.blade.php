@php
  $positions = config('committees.member_positions', []);
  $storedPosition = trim((string) ($assignment['position'] ?? ''));
  $preset = $assignment['position_preset'] ?? (in_array($storedPosition, $positions, true) ? $storedPosition : 'Other');
  $customPosition = $assignment['position_other'] ?? ($preset === 'Other' ? $storedPosition : '');
@endphp
<div class="member-assignment-row" data-assignment-row>
  <div class="field">
    <label for="assignment-{{ $index }}-committee">Committee</label>
    <select id="assignment-{{ $index }}-committee" name="assignments[{{ $index }}][committee_key]">
      <option value="">Select committee</option>
      @foreach($committees as $id => $label)
        <option value="{{ $id }}" {{ ($assignment['committee_key'] ?? '') === $id ? 'selected' : '' }}>{{ $label }}</option>
      @endforeach
    </select>
  </div>
  <div class="field">
    <label for="assignment-{{ $index }}-position-preset">Position</label>
    <select id="assignment-{{ $index }}-position-preset" name="assignments[{{ $index }}][position_preset]" data-position-preset>
      @foreach($positions as $position)
        <option value="{{ $position }}" {{ $preset === $position ? 'selected' : '' }}>{{ $position }}</option>
      @endforeach
      <option value="Other" {{ $preset === 'Other' ? 'selected' : '' }}>Other</option>
    </select>
    <div class="position-other" data-position-other @if($preset !== 'Other') hidden @endif>
      <label for="assignment-{{ $index }}-position-other">Custom position</label>
      <input id="assignment-{{ $index }}-position-other" type="text" name="assignments[{{ $index }}][position_other]" value="{{ $customPosition }}" maxlength="120" placeholder="Enter a position" @if($preset !== 'Other') disabled @endif />
    </div>
  </div>
  <button type="button" class="btn btn-danger btn-small" data-remove-assignment>Remove</button>
</div>
