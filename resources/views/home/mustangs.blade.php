@extends('home.layout')

@section('home-title')
    My Mustangs
@endsection

@section('home-content')
    {!! breadcrumbs(['My Mustangs' => 'mustangs']) !!}

    <h1>
        My Mustangs
    </h1>

    <p>This is a list of mustangs you own. Drag and drop to rearrange them.</p>

    @include('home._mustang_list')
@endsection
