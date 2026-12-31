@extends('layouts.app')

@section('title')
    {{ $storyline->name }}
@endsection

@section('content')
    {!! breadcrumbs(['Story Mode' => 'story', e($storyline->name) => $storyline->url, 'Play' => $storyline->url . '/play']) !!}
    @include('story._player', [
        'playUrl' => $storyline->url . '/play',
        'advanceUrl' => $storyline->url . '/advance',
        'artUrl' => $storyline->url . '/art',
        'logUrl' => $storyline->url . '/log',
        'exitUrl' => $storyline->url,
        'startLabel' => $isPlaying ? 'Continue' : 'Start',
    ])
@endsection
