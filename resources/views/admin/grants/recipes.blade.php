@extends('admin.layout')

@section('admin-title')
    Grant Recipes
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'Grant Recipes' => 'admin/grants/recipes']) !!}

    <h1>Grant Recipes</h1>

    <p>Unlock recipes for users. Only recipes that need unlocking are listed; anyone who already knows one is skipped. Each user is notified of each new recipe.</p>

    {!! Form::open(['url' => 'admin/grants/recipes']) !!}

    <div class="form-group">
        {!! Form::label('names[]', 'Username(s)') !!} {!! add_help('You can select up to 10 users at once.') !!}
        {!! Form::select('names[]', $users, null, ['id' => 'usernameList', 'class' => 'form-control', 'multiple']) !!}
    </div>

    <div class="form-group">
        {!! Form::label('recipe_ids[]', 'Recipe(s)') !!}
        {!! Form::select('recipe_ids[]', $recipes, null, ['id' => 'recipeList', 'class' => 'form-control', 'multiple']) !!}
    </div>

    <div class="form-group">
        {!! Form::label('data', 'Reason (Optional)') !!} {!! add_help('Noted in the recipe logs.') !!}
        {!! Form::text('data', null, ['class' => 'form-control', 'maxlength' => 400]) !!}
    </div>

    <div class="text-right">
        {!! Form::submit('Grant', ['class' => 'btn btn-primary']) !!}
    </div>

    {!! Form::close() !!}
@endsection

@section('scripts')
    @parent
    <script>
        $(function() {
            $('#usernameList').selectize({
                maxItems: 10
            });
            $('#recipeList').selectize({
                maxItems: 20
            });
        });
    </script>
@endsection
