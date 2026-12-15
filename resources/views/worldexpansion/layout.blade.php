@extends('layouts.app')

@section('title')
    World{!! View::hasSection('worldexpansion-title') ? ' :: ' . trim(View::getSection('worldexpansion-title')) : '' !!}
@endsection

@section('sidebar')
    @include('world._sidebar')
@endsection

@section('content')
    @yield('worldexpansion-content')
@endsection

@section('scripts')
    @parent
@endsection
