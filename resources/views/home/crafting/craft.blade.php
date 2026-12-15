@extends('home.layout')

@section('home-title')
    Craft {{ $recipe->name }}
@endsection

@section('home-content')
    {!! breadcrumbs(['Crafting' => 'crafting', $recipe->name => $recipe->craftUrl]) !!}

    <h1>Craft {{ $recipe->name }}</h1>

    @include('recipes._card', ['recipe' => $recipe, 'known' => $known, 'free' => $free])

    @if (!$known)
        <div class="alert alert-secondary"><i class="fas fa-lock"></i> You haven't unlocked this recipe yet.</div>
    @elseif (count($missing))
        <div class="alert alert-warning">
            You can't craft this yet. You still need to:
            <ul class="mb-0">
                @foreach ($missing as $line)
                    <li>{!! lcfirst($line) !!}</li>
                @endforeach
            </ul>
        </div>
    @else
        {!! Form::open(['method' => 'GET', 'url' => $recipe->craftUrl, 'class' => 'form-inline mb-3']) !!}
        {!! Form::label('times', 'How many?', ['class' => 'mr-2']) !!}
        {!! Form::number('times', $times, ['class' => 'form-control mr-2', 'min' => 1, 'max' => \App\Services\RecipeManager::MAX_TIMES, 'style' => 'width: 6rem']) !!}
        {!! Form::submit('Update', ['class' => 'btn btn-outline-primary']) !!}
        {!! Form::close() !!}

        {!! Form::open(['url' => $recipe->craftUrl, 'id' => 'craftForm']) !!}
        {!! Form::hidden('times', $times) !!}

        <h3>What you'll use</h3>
        @php $short = false; @endphp
        @foreach ($recipe->ingredients as $ingredient)
            @php $needed = $ingredient->quantity * $times; @endphp
            <div class="card mb-2 craft-ingredient" data-needed="{{ $needed }}">
                <div class="card-body py-2">
                    @if ($ingredient->ingredient_type == 'Currency')
                        @php
                            $currency = $ingredient->models->first();
                            $have = (int) ($wallet[$currency->id ?? 0] ?? 0);
                            $short = $short || $have < $needed;
                        @endphp
                        {!! $currency ? $currency->display($needed) : 'A deleted currency' !!}
                        <span class="badge {{ $have >= $needed ? 'badge-success' : 'badge-danger' }}">you have {{ $have }}</span>
                    @elseif ($ingredient->ingredient_type == 'Item')
                        @php
                            $itemId = $ingredient->data[0] ?? 0;
                            $have = $free[$itemId] ?? 0;
                            $short = $short || ($suggest[$ingredient->id][$itemId] ?? 0) < $needed;
                        @endphp
                        {{ $needed }} × {!! $ingredient->models->first()->displayName ?? 'a deleted item' !!}
                        <span class="badge {{ $have >= $needed ? 'badge-success' : 'badge-danger' }}">you have {{ $have }} free</span>
                    @else
                        @php
                            $options = array_intersect_key($free, array_flip($ingredient->eligibleItemIds));
                            $short = $short || array_sum($suggest[$ingredient->id] ?? []) < $needed;
                        @endphp
                        <div class="mb-1"><strong>{!! str_replace($ingredient->quantity . ' ×', $needed . ' ×', $ingredient->display) !!}</strong> <span class="small text-muted craft-count"></span></div>
                        @if (count($options))
                            <div class="row">
                                @foreach ($options as $itemId => $have)
                                    <div class="col-md-6 col-12 d-flex align-items-center mb-1">
                                        <input type="number" class="form-control form-control-sm mr-2 craft-use" style="width: 5rem" name="use[{{ $ingredient->id }}][{{ $itemId }}]" value="{{ $suggest[$ingredient->id][$itemId] ?? 0 }}" min="0" max="{{ $have }}" aria-label="How many {{ $items[$itemId]->name ?? 'items' }}">
                                        @if (isset($items[$itemId]))
                                            {!! $items[$itemId]->displayName !!}
                                        @endif
                                        <span class="text-muted small ml-1">({{ $have }} free)</span>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <span class="badge badge-danger">You don't have any of these free.</span>
                        @endif
                    @endif
                </div>
            </div>
        @endforeach

        <div class="text-right mt-3">
            @if ($short)
                <p class="text-danger small">You don't have enough of everything yet.</p>
            @endif
            {!! Form::button('<i class="fas fa-hammer"></i> Craft' . ($times > 1 ? ' ×' . $times : ''), ['type' => 'submit', 'class' => 'btn btn-primary', 'id' => 'craftButton', $short ? 'disabled' : 'data-ok' => 1]) !!}
        </div>
        {!! Form::close() !!}
    @endif
@endsection

@section('scripts')
    @parent
    <script>
        $(function() {
            // Show how many are chosen for each flexible ingredient
            function count() {
                $('.craft-ingredient').each(function() {
                    var $inputs = $(this).find('.craft-use');
                    if (!$inputs.length) return;
                    var sum = 0;
                    $inputs.each(function() {
                        sum += parseInt($(this).val()) || 0;
                    });
                    var needed = parseInt($(this).data('needed'));
                    $(this).find('.craft-count').text('(' + sum + ' of ' + needed + ' chosen)').toggleClass('text-danger', sum != needed);
                });
            }
            $('.craft-use').on('input change', count);
            count();
            $('#craftForm').on('submit', function() {
                $('#craftButton').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
            });
        });
    </script>
@endsection
