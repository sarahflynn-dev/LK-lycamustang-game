<tr class="limit-row" data-index="{{ $i }}">
    <td>{!! Form::select('limit_type[' . $i . ']', \App\Models\Recipe\RecipeLimit::TYPES, $limit->limit_type ?? null, ['class' => 'form-control limit-type', 'placeholder' => 'Choose a type', 'aria-label' => 'Requirement type']) !!}</td>
    <td class="limit-data">
        @if ($limit)
            {!! Form::select('limit_id[' . $i . ']', ['Item' => $items, 'Currency' => $currencies, 'Recipe' => $recipes][$limit->limit_type] ?? [], $limit->limit_id, ['class' => 'form-control', 'placeholder' => 'Choose...', 'aria-label' => 'Requirement']) !!}
        @endif
    </td>
    <td>{!! Form::number('limit_quantity[' . $i . ']', $limit->quantity ?? 1, ['class' => 'form-control', 'min' => 1, 'aria-label' => 'Quantity']) !!}</td>
    <td class="text-right"><a href="#" class="btn btn-danger remove-row">Remove</a></td>
</tr>
