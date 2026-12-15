@extends('home.layout')

@section('home-title')
    Crafting
@endsection

@section('home-content')
    {!! breadcrumbs(['Crafting' => 'crafting']) !!}

    <h1>Crafting</h1>

    <p>These are the recipes you can craft. The numbers show how many of each ingredient you have free (not held in trades, submissions or design updates, or in use). Browse every recipe in the <a href="{{ url('world/recipes') }}">encyclopedia</a>.</p>
    @if ($locked > 0)
        <p class="text-muted"><i class="fas fa-lock"></i> {{ $locked }} more recipe{{ $locked == 1 ? '' : 's' }} can be unlocked: from staff, as rewards, or from certain items.</p>
    @endif

    @forelse ($recipes as $recipe)
        @include('recipes._card', ['recipe' => $recipe, 'known' => true, 'free' => $free, 'craftButton' => true])
    @empty
        <div class="alert alert-secondary">You don't know any recipes yet.</div>
    @endforelse
@endsection
