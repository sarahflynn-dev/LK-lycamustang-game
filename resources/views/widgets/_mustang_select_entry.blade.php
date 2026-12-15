@php
    $mustangs = \App\Models\Mustang\Mustang::visible(Auth::check() ? Auth::user() : null)
        ->geno(0)
        ->orderBy('slug', 'DESC')
        ->get()
        ->pluck('fullName', 'slug')
        ->toArray();
    $tables = \App\Models\Loot\LootTable::orderBy('name')->pluck('name', 'id');
@endphp

<div class="submission-mustang mb-3 card">
    <div class="card-body">
        <div class="text-right"><a href="#" class="remove-mustang text-muted"><i class="fas fa-times"></i></a></div>
        <div class="row">
            <div class="col-md-2 align-items-stretch d-flex">
                <div class="d-flex text-center align-items-center">
                    <div class="mustang-image-blank hide">Enter mustang code.</div>
                    <div class="mustang-image-loaded">
                        @include('home._mustang', ['mustang' => $mustang->mustang ? $mustang->mustang : $mustang])
                    </div>
                </div>
            </div>
            <div class="col-md-10">
                <div class="form-group">
                    {!! Form::label('slug[]', 'Mustang Code') !!}
                    {!! Form::select('slug[]', $mustangs, $mustang->mustang ? $mustang->mustang->slug : $mustang->slug, ['class' => 'form-control mustang-code', 'placeholder' => 'Select Mustang']) !!}
                </div>
                <div class="mustang-rewards">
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
                            @foreach ($mustang->rewards ?? [] as $reward)
                                <tr class="mustang-reward-row">
                                    @if ($expanded_rewards)
                                        <td>
                                            {!! Form::select('mustang_rewardable_type[' . $mustang->mustang_id . '][]', ['Item' => 'Item', 'Currency' => 'Currency', 'LootTable' => 'Loot Table'], $reward->rewardable_type, [
                                                'class' => 'form-control mustang-rewardable-type',
                                                'placeholder' => 'Select Reward Type',
                                            ]) !!}
                                        </td>
                                        <td class="lootDivs">
                                            <div class="mustang-currencies  {{ $reward->rewardable_type == 'Currency' ? 'show' : 'hide' }}">{!! Form::select('mustang_rewardable_id[' . $mustang->mustang_id . '][]', $mustangCurrencies, $reward->rewardable_type == 'Currency' ? $reward->rewardable_id : null, [
                                                'class' => 'form-control mustang-currency-id',
                                                'placeholder' => 'Select Currency',
                                            ]) !!}</div>
                                            <div class="mustang-items  {{ $reward->rewardable_type == 'Item' ? 'show' : 'hide' }}">{!! Form::select('mustang_rewardable_id[' . $mustang->mustang_id . '][]', $items, $reward->rewardable_type == 'Item' ? $reward->rewardable_id : null, ['class' => 'form-control mustang-item-id', 'placeholder' => 'Select Item']) !!}</div>
                                            <div class="mustang-tables {{ $reward->rewardable_type == 'Loot Table' ? 'show' : 'hide' }}">{!! Form::select('mustang_rewardable_id[' . $mustang->mustang_id . '][]', $tables, $reward->rewardable_type == 'Loot Table' ? $reward->rewardable_id : null, [
                                                'class' => 'form-control mustang-table-id',
                                                'placeholder' => 'Select Loot Table',
                                            ]) !!}</div>
                                        </td>
                                    @else
                                        <td class="lootDivs">
                                            {!! Form::hidden('mustang_rewardable_type[' . $mustang->mustang_id . '][]', 'Currency', ['class' => 'mustang-rewardable-type']) !!}
                                            {!! Form::select('mustang_rewardable_id[' . $mustang->mustang_id . '][]', $mustangCurrencies, $reward->rewardable_type == 'Currency' ? $reward->rewardable_id : null, [
                                                'class' => 'form-control mustang-currency-id',
                                                'placeholder' => 'Select Currency',
                                            ]) !!}
                                        </td>
                                    @endif
                                    <td class="d-flex align-items-center">
                                        {!! Form::number('mustang_rewardable_quantity[' . $mustang->mustang_id . '][]', $reward->quantity, ['class' => 'form-control mr-2 mustang-rewardable-quantity']) !!}
                                        <a href="#" class="remove-reward d-block"><i class="fas fa-times text-muted"></i></a>
                                    </td>
                                </tr>
                            @endforeach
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
