@php
    $mustangs = \App\Models\Mustang\Mustang::visible(Auth::check() ? Auth::user() : null)
        ->geno(0)
        ->orderBy('slug', 'DESC')
        ->get()
        ->pluck('fullName', 'slug')
        ->toArray();
    $tables = \App\Models\Loot\LootTable::orderBy('name')->pluck('name', 'id');
@endphp

<div id="mustangComponents" class="hide">
    <div class="submission-mustang mb-3 card">
        <div class="card-body">
            <div class="text-right"><a href="#" class="remove-mustang text-muted"><i class="fas fa-times"></i></a></div>
            <div class="row">
                <div class="col-md-2 align-items-stretch d-flex">
                    <div class="d-flex text-center align-items-center">
                        <div class="mustang-image-blank">Enter mustang code.</div>
                        <div class="mustang-image-loaded hide"></div>
                    </div>
                </div>
                <div class="col-md-10">
                    <div class="form-group">
                        {!! Form::label('slug[]', 'Mustang Code') !!}
                        {!! Form::select('slug[]', $mustangs, null, ['class' => 'form-control mustang-code', 'placeholder' => 'Select Mustang']) !!}
                    </div>
                    <div class="mustang-rewards hide">
                        <h4>Mustang Rewards</h4>
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    @if ($expanded_rewards)
                                        <th width="35%">Reward Type</th>
                                        <th width="35%">Reward</th>
                                    @else
                                        <th width="70%">Reward</th>
                                    @endif
                                    <th width="30%">Amount</th>
                                </tr>
                            </thead>
                            <tbody class="mustang-rewards">
                            </tbody>
                        </table>
                        <div class="text-right">
                            <a href="#" class="btn btn-outline-primary btn-sm add-reward">Add Reward</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <table>
        <tr class="mustang-reward-row">

            @if ($expanded_rewards)
                <td>
                    {!! Form::select('mustang_rewardable_type[]', ['Item' => 'Item', 'Currency' => 'Currency'] + (isset($showLootTables) && $showLootTables ? ['LootTable' => 'Loot Table'] : []), null, [
                        'class' => 'form-control mustang-rewardable-type',
                        'placeholder' => 'Select Reward Type',
                    ]) !!}
                </td>
                <td class="lootDivs">
                    <div class="mustang-currencies hide">{!! Form::select('mustang_currency_id[]', $mustangCurrencies, 0, ['class' => 'form-control mustang-currency-id', 'placeholder' => 'Select Currency']) !!}</div>
                    <div class="mustang-items hide">{!! Form::select('mustang_item_id[]', $items, 0, ['class' => 'form-control mustang-item-id', 'placeholder' => 'Select Item']) !!}</div>
                    @if (isset($showLootTables) && $showLootTables)
                        <div class="mustang-loots hide">{!! Form::select('mustang_rewardable_id[]', $tables, 0, ['class' => 'form-control mustang-rtable-id', 'placeholder' => 'Select Loot Table']) !!}</div>
                    @endif
                </td>
            @else
                <td class="lootDivs">
                    {!! Form::hidden('mustang_rewardable_type[]', 'Currency', ['class' => 'mustang-rewardable-type']) !!}
                    <div class="mustang-currencies">{!! Form::select('mustang_currency_id[]', $mustangCurrencies, 0, ['class' => 'form-control mustang-currency-id', 'placeholder' => 'Select Currency']) !!}</div>
                </td>
            @endif

            <td class="d-flex align-items-center">
                {!! Form::number('mustang_rewardable_quantity[]', 1, ['class' => 'form-control mr-2 mustang-rewardable-quantity']) !!}
                <a href="#" class="remove-reward d-block"><i class="fas fa-times text-muted"></i></a>
            </td>
        </tr>
    </table>
</div>
