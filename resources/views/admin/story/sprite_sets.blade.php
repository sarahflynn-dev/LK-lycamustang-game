@extends('admin.story._layout')

@section('admin-title')
    Sprite Sets
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'Sprite Sets' => 'admin/story/sprite-sets']) !!}
    <h1>Sprite Sets</h1>
    <p>A sprite set turns one of the site's human characters into someone who can appear in a story. Each set has a name, a name color and at least one sprite.</p>

    <div class="text-right mb-3"><a class="btn btn-primary" href="{{ url('admin/story/sprite-sets/create') }}"><i class="fas fa-plus"></i> Create Sprite Set</a></div>
    @include('admin.story._search')

    {!! $sets->render() !!}
    <div class="story-grid mb-3">
        @forelse ($sets as $set)
            <a class="card story-tile" href="{{ $set->adminUrl }}">
                <img class="story-tile-sprite" src="{{ $set->sprites->first()?->imageUrl }}" alt="" loading="lazy" />
                <span class="story-tile-text">
                    <strong style="color: {{ $set->color }}">{{ $set->name }}</strong>
                    <small>{{ $set->sprites->count() }} {{ Str::plural('sprite', $set->sprites->count()) }}</small>
                </span>
            </a>
        @empty
            <p>No sprite sets found.</p>
        @endforelse
    </div>
    {!! $sets->render() !!}
@endsection
