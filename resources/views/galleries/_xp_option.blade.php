{{-- One option of an XP field --}}
<option value="{{ $option['id'] }}" data-xp="{{ $option['xp'] }}" {{ $option['id'] == $selected ? 'selected' : '' }}>{{ $option['name'] }} ({{ $option['xp'] }} XP)</option>
