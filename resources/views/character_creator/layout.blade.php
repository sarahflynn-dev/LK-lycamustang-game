@extends('layouts.app')

@section('title')
    Character Creator{!! View::hasSection('creator-title') ? ' :: ' . trim(View::getSection('creator-title')) : '' !!}
@endsection

@section('sidebar')
    @include('character_creator._sidebar')
@endsection

@section('content')
    @yield('creator-content')
@endsection

@section('scripts')
    @parent
@endsection
