@extends('layouts.app')

@section('title')
    Story Mode
@endsection

@section('content')
    {!! breadcrumbs(['Story Mode' => 'story']) !!}
    <h1>Story Mode</h1>
    <p>Your place saves by itself, so you can leave any time. Choices can't be undone until you reach an ending, and then you can play again to find the others.</p>

    @if ($storylines->count())
        <div class="story-list">
            @foreach ($storylines as $storyline)
                <a class="card story-card" href="{{ $storyline->url }}">
                    @if ($storyline->imageUrl)
                        <img class="story-card-image" src="{{ $storyline->imageUrl }}" alt="" loading="lazy" />
                    @else
                        <span class="story-card-image"></span>
                    @endif
                    <span class="story-card-text">
                        <strong>{{ $storyline->name }}</strong>
                        @if ($storyline->summary)
                            <span>{{ $storyline->summary }}</span>
                        @endif
                        @if ($storyline->endings->count())
                            <small>{{ $storyline->endings->whereIn('id', $found)->count() }} of {{ $storyline->endings->count() }} {{ Str::plural('ending', $storyline->endings->count()) }} found</small>
                        @endif
                        @if (in_array($storyline->id, $active))
                            <span class="badge badge-primary">In progress</span>
                        @elseif (in_array($storyline->id, $locked))
                            <span class="badge badge-secondary"><i class="fas fa-lock mr-1"></i>Locked</span>
                        @endif
                    </span>
                </a>
            @endforeach
        </div>
    @else
        <p>There aren't any stories yet. Check back soon!</p>
    @endif
@endsection
