@extends('missions.layout')

@section('title')
    {{ $mission->name }}
@endsection

@section('content')
    {!! breadcrumbs(['Missions' => 'missions', 'All Missions' => 'missions/missions', $mission->name => 'missions/' . $mission->id]) !!}
    @include('missions._mission_entry', ['mission' => $mission, 'isPage' => true])
@endsection
