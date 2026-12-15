@extends('user.layout')

@section('profile-title')
    {{ $user->name }}'s Mustangs
@endsection

@section('profile-content')
    {!! breadcrumbs(['Users' => 'users', $user->name => $user->url, 'Mustangs' => $user->url . '/mustangs']) !!}

    <h1>
        {!! $user->displayName !!}'s Mustangs
    </h1>

    @if ($user->herdName)
        <p>Herd: <strong>{{ $user->herdName }}</strong></p>
    @endif

    @include('user._mustangs', ['mustangs' => $mustangs, 'geno' => false])
@endsection
