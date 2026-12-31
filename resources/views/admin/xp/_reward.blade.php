<div class="xp-reward">
    <select name="{{ $name }}[{{ $rewardIndex }}][type]" class="form-control form-control-sm xp-reward-type" aria-label="Reward type">
        @foreach (['Item' => 'Item', 'Currency' => 'Currency', 'LootTable' => 'Loot Table', 'Geno' => 'Random Geno'] as $type => $label)
            <option value="{{ $type }}" {{ ($reward['type'] ?? 'Item') == $type ? 'selected' : '' }}>{{ $label }}</option>
        @endforeach
    </select>
    <select name="{{ $name }}[{{ $rewardIndex }}][id]" class="form-control form-control-sm xp-reward-id" data-selected="{{ $reward['id'] ?? '' }}" required aria-label="Reward"></select>
    <input type="number" name="{{ $name }}[{{ $rewardIndex }}][quantity]" value="{{ $reward['quantity'] ?? 1 }}" class="form-control form-control-sm xp-amount" min="1" max="{{ \App\Services\XpService::MAX_REWARD }}" step="1" required aria-label="Quantity" />
    <a href="#" class="xp-remove-reward text-muted" title="Remove reward" aria-label="Remove reward"><i class="fas fa-times"></i></a>
</div>
