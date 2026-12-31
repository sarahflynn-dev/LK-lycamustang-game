@extends('admin.layout')

@section('admin-title')
    {{ $recipe->id ? 'Edit' : 'Create' }} Recipe
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'Recipes' => 'admin/data/recipes', ($recipe->id ? 'Edit' : 'Create') . ' Recipe' => $recipe->id ? 'admin/data/recipes/edit/' . $recipe->id : 'admin/data/recipes/create']) !!}

    <h1>
        {{ $recipe->id ? 'Edit' : 'Create' }} Recipe
        @if ($recipe->id)
            <a href="#" class="btn btn-outline-danger float-right delete-recipe-button">Delete Recipe</a>
        @endif
    </h1>

    {!! Form::open(['url' => $recipe->id ? 'admin/data/recipes/edit/' . $recipe->id : 'admin/data/recipes/create', 'files' => true]) !!}

    <h3>Basic Information</h3>

    <div class="form-group">
        {!! Form::label('name', 'Name') !!}
        {!! Form::text('name', old('name', $recipe->name), ['class' => 'form-control', 'maxlength' => 191]) !!}
    </div>

    <div class="form-group">
        {!! Form::label('image', 'Picture (Optional)') !!}
        @if ($recipe->imageUrl)
            <div class="recipe-image mb-2"><img src="{{ $recipe->imageUrl }}" alt="Current picture" /></div>
        @endif
        <div class="custom-file">
            {!! Form::label('image', 'Choose file...', ['class' => 'custom-file-label']) !!}
            {!! Form::file('image', ['data-crop', 'class' => 'custom-file-input', 'accept' => 'image/png']) !!}
        </div>
        <div class="text-muted">PNG, up to 2 MB. Shown at up to 150px wide.</div>
        @if ($recipe->has_image)
            <div class="form-check">
                {!! Form::checkbox('remove_image', 1, false, ['class' => 'form-check-input', 'id' => 'remove_image']) !!}
                {!! Form::label('remove_image', 'Remove current picture', ['class' => 'form-check-label']) !!}
            </div>
        @endif
    </div>

    <div class="form-group">
        {!! Form::label('description', 'Description (Optional)') !!}
        {!! Form::textarea('description', old('description', $recipe->description), ['class' => 'form-control wysiwyg']) !!}
    </div>

    <div class="row">
        <div class="col-md-6 form-group">
            {!! Form::checkbox('needs_unlocking', 1, old('needs_unlocking', $recipe->needs_unlocking), ['class' => 'form-check-input', 'data-toggle' => 'toggle', 'id' => 'needs_unlocking']) !!}
            {!! Form::label('needs_unlocking', 'Needs unlocking', ['class' => 'form-check-label ml-3']) !!} {!! add_help('Off: every member knows this recipe. On: members must unlock it first (grants, rewards, or a Recipe item).') !!}
        </div>
        <div class="col-md-6 form-group">
            {!! Form::checkbox('is_visible', 1, old('is_visible', $recipe->id ? $recipe->is_visible : 1), ['class' => 'form-check-input', 'data-toggle' => 'toggle', 'id' => 'is_visible']) !!}
            {!! Form::label('is_visible', 'Visible', ['class' => 'form-check-label ml-3']) !!} {!! add_help('Hidden recipes can\'t be seen or crafted by members, even ones who unlocked them.') !!}
        </div>
    </div>

    <h3>Ingredients</h3>
    <p>What's used up each time it's crafted. "Any of" ingredients let members choose which of the items to use.</p>
    <table class="table table-sm">
        <thead>
            <tr>
                <th width="30%">Type</th>
                <th width="45%">Ingredient</th>
                <th width="15%">Quantity</th>
                <th width="10%"></th>
            </tr>
        </thead>
        <tbody id="ingredientRows">
            @foreach ($recipe->ingredients as $i => $ingredient)
                @include('admin.recipes._ingredient_row', ['i' => $i, 'ingredient' => $ingredient])
            @endforeach
        </tbody>
    </table>
    <div class="text-right mb-4"><a href="#" class="btn btn-outline-info" id="addIngredient">Add Ingredient</a></div>

    <h3>Rewards</h3>
    <p>What members get each time they craft it. Loot tables are rolled once per craft.</p>
    @include('widgets._loot_select', ['loots' => $recipe->id ? $recipe->rewards : null, 'showLootTables' => true, 'showRaffles' => true, 'showRecipes' => true])

    <h3>Requirements (Optional)</h3>
    <p>Things members must have to craft it, which aren't used up.</p>
    {!! Form::hidden('is_limited', 1) !!}
    <table class="table table-sm">
        <thead>
            <tr>
                <th width="30%">Type</th>
                <th width="45%">Needs</th>
                <th width="15%">Quantity</th>
                <th width="10%"></th>
            </tr>
        </thead>
        <tbody id="limitRows">
            @foreach ($recipe->limits as $i => $limit)
                @include('admin.recipes._limit_row', ['i' => $i, 'limit' => $limit])
            @endforeach
        </tbody>
    </table>
    <div class="text-right mb-4"><a href="#" class="btn btn-outline-info" id="addLimit">Add Requirement</a></div>

    <div class="text-right">
        {!! Form::submit($recipe->id ? 'Edit' : 'Create', ['class' => 'btn btn-primary']) !!}
    </div>

    {!! Form::close() !!}

    {{-- Templates for new rows --}}
    <div class="hide" id="recipeTemplates">
        <table>
            <tbody>
                @include('admin.recipes._ingredient_row', ['i' => '__i__', 'ingredient' => null])
                @include('admin.recipes._limit_row', ['i' => '__i__', 'limit' => null])
            </tbody>
        </table>
        @include('admin.recipes._ingredient_selects', ['i' => '__i__', 'type' => null, 'selected' => []])
        @foreach (['Item' => $items, 'Currency' => $currencies, 'Recipe' => $recipes] as $type => $options)
            {!! Form::select('limit_id[__i__]', $options, null, ['class' => 'form-control limit-select-' . $type, 'placeholder' => 'Choose...']) !!}
        @endforeach
    </div>

    @include('widgets._loot_select_row', ['showLootTables' => true, 'showRaffles' => true, 'showRecipes' => true])

    @if ($recipe->id)
        <h3>Preview</h3>
        @include('recipes._card', ['recipe' => $recipe, 'known' => true])
    @endif
@endsection

@section('scripts')
    @parent
    @include('js._loot_js', ['showLootTables' => true, 'showRaffles' => true, 'showRecipes' => true])
    <script>
        $(function() {
            var next = 1000;

            // Ingredients: the data cell depends on the type
            function setIngredientType($row) {
                var i = $row.data('index');
                var type = $row.find('.ingredient-type').val();
                var $cell = $row.find('.ingredient-data').empty();
                if (!type) return;
                var $select = $('#recipeTemplates .ingredient-select-' + type).clone();
                $select.attr('name', 'ingredient_data[' + i + '][]');
                $cell.append($select);
                $select.selectize();
            }

            function addRow(templateClass, $target, setup) {
                var i = next++;
                var html = $('#recipeTemplates .' + templateClass)[0].outerHTML.replace(/__i__/g, i);
                var $row = $(html);
                $target.append($row);
                setup($row);
            }

            $('#ingredientRows').on('change', '.ingredient-type', function() {
                setIngredientType($(this).closest('tr'));
            });
            $('#addIngredient').on('click', function(e) {
                e.preventDefault();
                addRow('ingredient-row', $('#ingredientRows'), function() {});
            });
            $('#ingredientRows .ingredient-data select').selectize();

            // Requirements
            $('#limitRows').on('change', '.limit-type', function() {
                var $row = $(this).closest('tr');
                var $cell = $row.find('.limit-data').empty();
                if (!$(this).val()) return;
                var $select = $('#recipeTemplates .limit-select-' + $(this).val()).clone();
                $select.attr('name', 'limit_id[' + $row.data('index') + ']');
                $cell.append($select);
                $select.selectize();
            });
            $('#addLimit').on('click', function(e) {
                e.preventDefault();
                addRow('limit-row', $('#limitRows'), function() {});
            });
            $('#limitRows .limit-data select').selectize();

            $('#ingredientRows, #limitRows').on('click', '.remove-row', function(e) {
                e.preventDefault();
                $(this).closest('tr').remove();
            });

            $('.delete-recipe-button').on('click', function(e) {
                e.preventDefault();
                loadModal("{{ url('admin/data/recipes/delete') }}/{{ $recipe->id }}", 'Delete Recipe');
            });
        });
    </script>
@endsection
