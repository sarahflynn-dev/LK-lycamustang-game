@extends('layouts.app')

@section('title')
    {{ ucfirst(__('dailies.dailies')) }}{!! View::hasSection('dailies-title') ? ' :: ' . trim(View::getSection('dailies-title')) : '' !!}
@endsection

@section('sidebar')
    @include('dailies._sidebar')
@endsection

@section('content')
    @yield('dailies-content')
@endsection

@section('scripts')
    @parent
@endsection
