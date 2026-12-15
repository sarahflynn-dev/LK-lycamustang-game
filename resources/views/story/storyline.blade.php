@extends('layouts.app')

@section('title')
    {{ $storyline->name }}
@endsection

@section('content')
    {!! breadcrumbs(['Story Mode' => 'story', e($storyline->name) => $storyline->url]) !!}
    @if ($storyline->imageUrl)
        <img class="story-page-cover mb-4" src="{{ $storyline->imageUrl }}" alt="" />
    @endif
    <h1>{{ $storyline->name }}</h1>
    @if ($storyline->parsed_description)
        <div class="parsed-text">{!! $storyline->parsed_description !!}</div>
    @elseif ($storyline->summary)
        <p>{{ $storyline->summary }}</p>
    @endif
    @if ($isLocked)
        <h2>Requirements</h2>
        <p>You'll need these before you can start.</p>
        @include('widgets._prerequisites', ['object' => $storyline])
        <button type="button" class="btn btn-secondary btn-lg mb-4" disabled><i class="fas fa-lock mr-1"></i> Locked</button>
    @else
        <a class="btn btn-primary btn-lg mb-4" href="{{ $storyline->url }}/play">{{ $isPlaying ? 'Continue' : ($claims->count() ? 'Play Again' : 'Start') }}</a>
    @endif

    @if ($storyline->endings->count())
        <h2>Endings</h2>
        <p>You've found {{ $claims->count() }} of {{ $storyline->endings->count() }}.</p>
        <div class="story-list mb-4">
            @foreach ($storyline->endings as $ending)
                @php
                    $claim = $claims[$ending->id] ?? null;
                @endphp
                <div class="card story-card">
                    @if ($claim && $ending->imageUrl)
                        <img class="story-card-image" src="{{ $ending->imageUrl }}" alt="" loading="lazy" />
                    @else
                        <span class="story-card-image story-ending-missing" aria-hidden="true"><i class="fas fa-{{ $claim ? 'book-open' : 'question' }}"></i></span>
                    @endif
                    <div class="story-card-text">
                        <strong>{{ $claim ? $ending->name : 'Not found yet' }}</strong>
                        @if ($claim?->rewards)
                            <small>You received: {{ implode(', ', $claim->rewards) }}</small>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    @if ($credits->count())
        <h2>Credits</h2>
        <ul class="list-unstyled">
            @foreach ($credits as $credit)
                <li>{{ $credit }}</li>
            @endforeach
        </ul>
    @endif
@endsection
