@extends('world.layout')

@section('world-title')
    Recipes
@endsection

@section('content')
    {!! breadcrumbs(['World' => 'world', 'Recipes' => 'world/recipes']) !!}
    <h1>Recipes</h1>

    <p>Recipes turn items and currency into something new. Some everyone knows; others need unlocking first.
        @auth
            Craft the ones you know from <a href="{{ url('crafting') }}">Crafting</a>.
        @endauth
    </p>

    <div>
        {!! Form::open(['method' => 'GET', 'class' => '']) !!}
        <div class="form-inline justify-content-end">
            <div class="form-group ml-3 mb-3">
                {!! Form::text('name', Request::get('name'), ['class' => 'form-control', 'placeholder' => 'Name', 'aria-label' => 'Name']) !!}
            </div>
            <div class="form-group ml-3 mb-3">
                {!! Form::select('type', ['' => 'All recipes', 'free' => 'Known by everyone', 'locked' => 'Need unlocking'] + (Auth::check() ? ['known' => 'Ones I can craft'] : []), Request::get('type'), ['class' => 'form-control', 'aria-label' => 'Show']) !!}
            </div>
            <div class="form-group ml-3 mb-3">
                @include('widgets._list_sort', ['default' => 'alpha'])
            </div>
            <div class="form-group ml-3 mb-3">
                {!! Form::submit('Search', ['class' => 'btn btn-primary']) !!}
            </div>
        </div>
        {!! Form::close() !!}
    </div>

    @include('world._page_toggle', ['entries' => $recipes])
    {!! $recipes->render() !!}
    <div class="entry-grid">
        @foreach ($recipes as $recipe)
            @include('recipes._card', ['recipe' => $recipe, 'known' => Auth::check() && $recipe->isKnownBy(Auth::user())])
        @endforeach
    </div>
    {!! $recipes->render() !!}

    <div class="text-center mt-4 small text-muted">{{ $recipes->total() }} result{{ $recipes->total() == 1 ? '' : 's' }} found.</div>
@endsection
