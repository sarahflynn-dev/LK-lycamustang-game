@extends('layouts.app')

@section('title')
    Geno Masterlist
@endsection

@section('sidebar')
    @include('browse._sidebar')
@endsection

@section('content')
    {!! breadcrumbs(['Geno Masterlist' => 'genos']) !!}
    <h1>Geno Masterlist</h1>

    @include('browse._masterlist_content', ['mustangs' => $slots])
@endsection

@section('scripts')
    @include('browse._masterlist_js')
@endsection
