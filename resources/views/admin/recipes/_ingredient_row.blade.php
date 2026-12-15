<tr class="ingredient-row" data-index="{{ $i }}">
    <td>{!! Form::select('ingredient_type[' . $i . ']', \App\Models\Recipe\RecipeIngredient::TYPES, $ingredient->ingredient_type ?? null, ['class' => 'form-control ingredient-type', 'placeholder' => 'Choose a type', 'aria-label' => 'Ingredient type']) !!}</td>
    <td class="ingredient-data">
        @if ($ingredient)
            @include('admin.recipes._ingredient_selects', ['i' => $i, 'type' => $ingredient->ingredient_type, 'selected' => $ingredient->data])
        @endif
    </td>
    <td>{!! Form::number('ingredient_quantity[' . $i . ']', $ingredient->quantity ?? 1, ['class' => 'form-control', 'min' => 1, 'aria-label' => 'Quantity']) !!}</td>
    <td class="text-right"><a href="#" class="btn btn-danger remove-row">Remove</a></td>
</tr>
