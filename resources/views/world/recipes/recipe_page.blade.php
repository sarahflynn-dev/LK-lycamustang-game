@extends('world.layout')

@section('world-title')
    {{ $recipe->name }}
@endsection

@section('content')
    {!! breadcrumbs(['World' => 'world', 'Recipes' => 'world/recipes', $recipe->name => $recipe->url]) !!}

    @if (Auth::check() && Auth::user()->hasPower('edit_data'))
        <a href="{{ url('admin/data/recipes/edit/' . $recipe->id) }}" class="btn btn-outline-info btn-sm float-right"><i class="fas fa-pencil-alt"></i> Edit</a>
    @endif

    @include('recipes._card', ['recipe' => $recipe, 'known' => $known, 'craftButton' => $known])

    @auth
        @if (!$known)
            <div class="alert alert-secondary">You haven't unlocked this recipe yet. Recipes can be unlocked by staff, as rewards, or from certain items.</div>
        @endif
    @else
        <div class="alert alert-secondary"><a href="{{ url('login') }}">Log in</a> to craft recipes.</div>
    @endauth
@endsection
