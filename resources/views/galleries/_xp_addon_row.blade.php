{{-- An item attached to the piece, and who it's for. The second list is filled in by _mustang_select_js. --}}
<div class="xp-addon flex-wrap">
    <select name="addon_stack[]" class="form-control form-control-sm xp-addon-stack" aria-label="Item">
        <option value="">Select Item</option>
        @foreach ($xpForm['stacks'] as $stackId => $stack)
            <option value="{{ $stackId }}" data-xp="{{ json_encode($stack['xp']) }}" {{ $stackId == ($addon['stack'] ?? null) ? 'selected' : '' }}>
                {{ $stack['name'] }} ({{ collect($stack['xp'])->map(fn($xp, $type) => '+' . $xp . ' XP, ' . $type)->join('; ') }}) ×{{ $stack['free'] }}</option>
        @endforeach
    </select>
    <select name="addon_target[]" class="form-control form-control-sm xp-addon-target" data-selected="{{ $addon['target'] ?? '' }}" aria-label="Use on">
        <option value="">Use On</option>
    </select>
    <a href="#" class="remove-addon text-muted" aria-label="Remove item"><i class="fas fa-times"></i></a>
    <div class="xp-addon-error w-100 small text-danger" aria-live="polite"></div>
</div>
