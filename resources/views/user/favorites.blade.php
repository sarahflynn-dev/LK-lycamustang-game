@extends('user.layout')

@section('profile-title')
    {{ $user->name }}'s Favorites
@endsection

@section('profile-content')
    @if ($mustangs)
        {!! breadcrumbs(['Users' => 'users', $user->name => $user->url, 'Favorites' => $user->url . '/favorites', 'Own Mustangs' => $user->url . '/favorites/own-mustangs']) !!}
    @else
        {!! breadcrumbs(['Users' => 'users', $user->name => $user->url, 'Favorites' => $user->url . '/favorites']) !!}
    @endif

    <h1>
        {{ $mustangs ? 'Own Mustang ' : '' }}Favorites
    </h1>

    @if ($mustangs)
        <p>These are {{ Auth::check() && Auth::user()->id == $user->id ? 'your' : $user->name . '\'s' }} favorites which feature <a href="{{ url($user->url . '/mustangs') }}">mustangs
                {{ Auth::check() && Auth::user()->id == $user->id ? 'you' : 'they' }} own</a>.</p>
    @endif

    @if (isset($favorites) && $favorites->count())
        {!! $favorites->render() !!}

        <div class="d-flex align-content-around flex-wrap mb-2">
            @foreach ($favorites as $submission)
                @include('galleries._thumb', ['submission' => $submission, 'gallery' => false])
            @endforeach
        </div>

        {!! $favorites->render() !!}
    @else
        <p>No favorites found!</p>
    @endif

@endsection
