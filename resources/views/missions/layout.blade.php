@extends('layouts.app')

@section('title')
    Missions{!! View::hasSection('missions-title') ? ' :: ' . trim(View::getSection('missions-title')) : '' !!}
@endsection

@section('sidebar')
    @include('missions._sidebar')
@endsection

@section('content')
    @yield('missions-content')
@endsection

@section('scripts')
    @parent
@endsection
