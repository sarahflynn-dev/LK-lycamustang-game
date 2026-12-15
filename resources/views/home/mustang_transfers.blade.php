@extends('home.layout')

@section('home-title')
    Mustang Transfers
@endsection

@section('home-content')
    {!! breadcrumbs(['Mustang Transfers' => 'mustangs/transfers']) !!}

    <h1>
        Mustang Transfers
    </h1>

    <ul class="nav nav-tabs mb-3">
        <li class="nav-item">
            <a class="nav-link {{ set_active('mustangs/transfers/incoming*') }}" href="{{ url('mustangs/transfers/incoming') }}">Incoming</a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ set_active('mustangs/transfers/outgoing*') }}" href="{{ url('mustangs/transfers/outgoing') }}">Outgoing</a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ set_active('mustangs/transfers/completed*') }}" href="{{ url('mustangs/transfers/completed') }}">Completed</a>
        </li>
    </ul>

    {!! $transfers->render() !!}
    @foreach ($transfers as $transfer)
        @include('home._transfer', ['transfer' => $transfer])
    @endforeach
    {!! $transfers->render() !!}
@endsection
