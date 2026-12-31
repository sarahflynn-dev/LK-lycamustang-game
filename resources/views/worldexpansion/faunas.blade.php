@extends('worldexpansion.layout')

@section('worldexpansion-title')
    Fauna
@endsection

@section('worldexpansion-content')
    @include('worldexpansion._nature_list', ['entries' => $faunas, 'kind' => 'Fauna', 'path' => 'world/faunas'])
@endsection
