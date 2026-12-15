@extends('layouts.app')

@section('title')
    {{ ucfirst(__('showcase.showcases')) }}{!! View::hasSection('showcases-title') ? ' :: ' . trim(View::getSection('showcases-title')) : '' !!}
@endsection

@section('sidebar')
    @include('home.showcases._sidebar')
@endsection

@section('content')
    @yield('showcases-content')
@endsection

@section('scripts')
    @parent
@endsection
