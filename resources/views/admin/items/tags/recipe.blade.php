@php $tagData = $tag->getData(); @endphp
<h3>Recipe</h3>

<p>Using this item teaches the member one recipe, chosen at random from the ones below that they don't know yet. Only recipes that need unlocking can be chosen. If they already know them all, the item can't be used.</p>

<div class="form-group">
    {!! Form::checkbox('all_recipes', 1, $tagData['all'], ['class' => 'form-check-input', 'data-toggle' => 'toggle', 'id' => 'all_recipes']) !!}
    {!! Form::label('all_recipes', 'Any recipe that needs unlocking', ['class' => 'form-check-label ml-3']) !!}
</div>

<div class="form-group" id="recipeChoice">
    {!! Form::label('recipe_ids[]', 'Or only these recipes') !!}
    {!! Form::select('recipe_ids[]', $recipes, $tagData['recipes'], ['id' => 'recipeTagList', 'class' => 'form-control', 'multiple']) !!}
</div>
