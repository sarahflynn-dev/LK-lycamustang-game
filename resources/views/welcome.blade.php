@extends('layouts.app')

@section('title')
    Home
@endsection

@if (Auth::check())
    @section('banner')
        @include('pages._dashboard_banner')
    @endsection
@endif

@section('content')
    @if (Auth::check())
        @include('pages._dashboard')
    @else
        @include('pages._logged_out')
    @endif
@endsection
