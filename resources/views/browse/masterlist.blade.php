@extends('layouts.app')

@section('title')
    Discovered Mustangs
@endsection

@section('sidebar')
    @include('browse._sidebar')
@endsection

@section('content')
    {!! breadcrumbs(['Discovered Mustangs' => 'masterlist']) !!}
    <h1>Discovered Mustangs</h1>

    @include('browse._masterlist_content', ['mustangs' => $mustangs])
@endsection

@section('scripts')
    @include('browse._masterlist_js')
@endsection
