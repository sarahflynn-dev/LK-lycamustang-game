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

    <h2>Your Facility</h2>
    <p>If you close your Facility, your mustangs go back to being a wild herd.</p>
    {!! Form::open(['url' => 'mustangs/facility']) !!}
    {!! Form::hidden('open', 0) !!}
    {!! Form::submit('Close Facility', ['class' => 'btn btn-secondary']) !!}
    {!! Form::close() !!}
@endsection
