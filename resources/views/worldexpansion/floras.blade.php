@extends('worldexpansion.layout')

@section('worldexpansion-title')
    Flora
@endsection

@section('worldexpansion-content')
    @include('worldexpansion._nature_list', ['entries' => $floras, 'kind' => 'Flora', 'path' => 'world/floras'])
@endsection
