{{-- One select per ingredient type; with $type set, only that one. --}}
@php
    $pools = [
        'Item' => [$items, false, 'Choose an item'],
        'MultiItem' => [$items, true, 'Choose items'],
        'Category' => [$categories, false, 'Choose a category'],
        'MultiCategory' => [$categories, true, 'Choose categories'],
        'Currency' => [$currencies, false, 'Choose a currency'],
    ];
@endphp
@foreach ($pools as $poolType => [$options, $multiple, $placeholder])
    @if (!$type || $type == $poolType)
        {!! Form::select('ingredient_data[' . $i . '][]', $options, $selected, ['class' => 'form-control ingredient-select-' . $poolType, 'placeholder' => $multiple ? null : $placeholder, 'aria-label' => $placeholder] + ($multiple ? ['multiple' => 'multiple', 'data-placeholder' => $placeholder] : [])) !!}
    @endif
@endforeach
