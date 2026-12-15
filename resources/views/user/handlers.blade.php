@extends('user.layout')

@section('profile-title')
    {{ $user->name }}'s Handlers
@endsection

@section('profile-content')
    {!! breadcrumbs(['Users' => 'users', $user->name => $user->url, 'Handlers' => $user->url . '/handlers']) !!}

    <h1>{!! $user->displayName !!}'s Handlers</h1>

    @if ($characters->count())
        {!! $characters->render() !!}
        @include('characters._grid')
        {!! $characters->render() !!}
    @else
        <p>No handlers found.</p>
    @endif
@endsection
