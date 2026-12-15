@extends('missions.layout')

@section('missions-title')
    Home
@endsection

@section('content')
    {!! breadcrumbs(['Missions' => 'missions']) !!}

    <h1>Missions</h1>
    <div class="row">
        <div class="col-12">
            <div class="card mb-4">
                <div class="card-body text-center">
                    <img src="{{ asset('images/inventory.png') }}" alt="Missions" />
                    <h5 class="card-title">Missions</h5>
                </div>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item"><a href="{{ url('missions/mission-categories') }}">Missions Categories</a></li>
                    <li class="list-group-item"><a href="{{ url('missions/missions') }}">All Missions</a></li>
                </ul>
            </div>
        </div>
    </div>
@endsection
