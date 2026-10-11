<div class="member-assignment-row" data-assignment-row style="display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr) auto;gap:.75rem;align-items:end;margin-top:.75rem">
  <div class="field" style="margin:0">
    <label for="assignment-{{ $index }}-committee">Committee</label>
    <select id="assignment-{{ $index }}-committee" name="assignments[{{ $index }}][committee_key]">
      <option value="">Select committee</option>
      @foreach($committees as $id => $label)
        <option value="{{ $id }}" {{ ($assignment['committee_key'] ?? '') === $id ? 'selected' : '' }}>{{ $label }}</option>
      @endforeach
    </select>
  </div>
  <div class="field" style="margin:0">
    <label for="assignment-{{ $index }}-position">Position</label>
    <input id="assignment-{{ $index }}-position" name="assignments[{{ $index }}][position]" value="{{ $assignment['position'] ?? 'Member' }}" maxlength="120" placeholder="Member" />
  </div>
  <button type="button" class="btn btn-danger btn-small" data-remove-assignment>Remove</button>
</div>
