@extends('home.layout')

@section('home-title')
    Sightings
@endsection

@section('home-content')
    {!! breadcrumbs(['Sightings' => 'sightings']) !!}
    <h1>Sightings</h1>
    <p>Wild mustangs stay here until somebody catches them. The rarer the mustang, the more choices you need to get through in a row.</p>

    @if ($attempt)
        <div class="alert alert-warning">You're chasing <a href="{{ $attempt->sighting->url }}">{{ $attempt->sighting->name }}</a>. Get back to it before somebody else catches up!</div>
    @endif

    @if ($catches->count())
        <h2>Your Catches</h2>
        <p>Link your claim art on each one before its time runs out. Once staff approve it, the mustang is added to your Genos.</p>
        <div class="sighting-grid mb-4">
            @foreach ($catches as $sighting)
                @include('sightings._card')
            @endforeach
        </div>
        <h2>In the Wild</h2>
    @endif

    @if ($sightings->count())
        <div class="sighting-grid mb-3">
            @foreach ($sightings as $sighting)
                @include('sightings._card')
            @endforeach
        </div>
        {!! $sightings->render() !!}
    @else
        <p>No wild mustangs are in the area right now. Check back soon.</p>
    @endif
@endsection
