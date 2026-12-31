@extends('worldexpansion.layout')

@section('worldexpansion-title')
    Flora :: {{ $flora->name }}
@endsection

@section('worldexpansion-content')
    @include('worldexpansion._nature_entry', ['entry' => $flora, 'kind' => 'Flora', 'path' => 'world/floras', 'icon' => 'fa-seedling'])
@endsection
