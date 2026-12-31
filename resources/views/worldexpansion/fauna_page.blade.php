@extends('worldexpansion.layout')

@section('worldexpansion-title')
    Fauna :: {{ $fauna->name }}
@endsection

@section('worldexpansion-content')
    @include('worldexpansion._nature_entry', ['entry' => $fauna, 'kind' => 'Fauna', 'path' => 'world/faunas', 'icon' => 'fa-paw'])
@endsection
