{{-- An option or level: a name and its XP. Rows are saved in the order they're shown, so $index only has to be unique. --}}
<div class="xp-row">
    @if ($sortable)
        <span class="xp-handle text-muted" title="Drag to reorder"><i class="fas fa-arrows-alt-v"></i></span>
    @endif
    @if (!empty($row['id']))
        <input type="hidden" name="{{ $name }}[{{ $index }}][id]" value="{{ $row['id'] }}" />
    @endif
    <input type="text" name="{{ $name }}[{{ $index }}][name]" value="{{ $row['name'] ?? '' }}" class="form-control form-control-sm" maxlength="100" required placeholder="Name" aria-label="Name" />
    <input type="number" name="{{ $name }}[{{ $index }}][xp]" value="{{ $row['xp'] ?? '' }}" class="form-control form-control-sm xp-amount" min="0" max="{{ \App\Services\XpService::MAX_XP }}" step="1" required placeholder="0"
        aria-label="XP" />
    <span class="small text-muted">XP</span>
    <a href="#" class="xp-remove text-muted" title="Remove" aria-label="Remove"><i class="fas fa-times"></i></a>
</div>
