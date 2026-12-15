@extends('user.layout')

@section('profile-title')
    {{ $user->name }}'s Genos
@endsection

@section('profile-content')
    {!! breadcrumbs(['Users' => 'users', $user->name => $user->url, 'Genos' => $user->url . '/genos']) !!}

    <h1>
        {!! $user->displayName !!}'s Genos
    </h1>

    @include('user._mustangs', ['mustangs' => $genos, 'geno' => true])
@endsection
