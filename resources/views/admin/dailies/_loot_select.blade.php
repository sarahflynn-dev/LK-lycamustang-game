<div class="text-right mb-3">
    <a href="#" class="btn btn-outline-info" id="addLoot">Add Reward</a>
</div>
<table class="table table-sm" id="lootTable">
    <thead>
        <tr>
            <th style="width: 7em;">{{ $stepLabel }}</th>
            <th style="width: 25%;">Reward Type</th>
            <th>Reward</th>
            <th style="width: 7em;">Quantity</th>
            <th style="width: 6em;"></th>
        </tr>
    </thead>
    <tbody id="lootTableBody">
        @foreach ($loots as $loot)
            <tr class="loot-row">
                <td>{!! Form::number('step[]', $loot->step, ['class' => 'form-control', 'min' => 0]) !!}</td>
                <td>{!! Form::select('rewardable_type[]', App\Models\Daily\DailyReward::TYPES, $loot->rewardable_type, ['class' => 'form-control reward-type', 'placeholder' => 'Select Reward Type']) !!}</td>
                <td class="loot-row-select">
                    @if ($loot->rewardable_type == 'Item')
                        {!! Form::select('rewardable_id[]', $items, $loot->rewardable_id, ['class' => 'form-control item-select selectize', 'placeholder' => 'Select Item']) !!}
                    @elseif ($loot->rewardable_type == 'Currency')
                        {!! Form::select('rewardable_id[]', $currencies, $loot->rewardable_id, ['class' => 'form-control currency-select selectize', 'placeholder' => 'Select Currency']) !!}
                    @elseif ($loot->rewardable_type == 'LootTable')
                        {!! Form::select('rewardable_id[]', $tables, $loot->rewardable_id, ['class' => 'form-control table-select selectize', 'placeholder' => 'Select Loot Table']) !!}
                    @elseif ($loot->rewardable_type == 'Geno')
                        {!! Form::select('rewardable_id[]', $genoPresets, $loot->rewardable_id, ['class' => 'form-control geno-select selectize', 'placeholder' => 'Select Random Geno']) !!}
                    @elseif ($loot->rewardable_type == 'Raffle')
                        {!! Form::select('rewardable_id[]', $raffles, $loot->rewardable_id, ['class' => 'form-control raffle-select selectize', 'placeholder' => 'Select Raffle']) !!}
                    @endif
                </td>
                <td>{!! Form::number('quantity[]', $loot->quantity, ['class' => 'form-control', 'min' => 1]) !!}</td>
                <td class="text-right"><a href="#" class="btn btn-danger remove-loot-button">Remove</a></td>
            </tr>
        @endforeach
    </tbody>
</table>
