@extends('admin.story._layout')

@section('admin-title')
    Edit Episode
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'Storylines' => 'admin/story/storylines', e($storyline->name) => $storyline->adminUrl, e($episode->route->fullName) => $episode->route->adminUrl, e($episode->name) => $episode->adminUrl]) !!}
    <h1>{{ $episode->name }}</h1>

    {!! Form::open(['url' => 'admin/story/parts/episodes/edit/' . $episode->id]) !!}
    <div class="form-group">
        {!! Form::label('name', 'Name') !!}
        {!! Form::text('name', $episode->name, ['class' => 'form-control', 'maxlength' => 100, 'required']) !!}
    </div>
    <div class="form-group">
        {!! Form::checkbox('is_published', 1, $episode->is_published, ['class' => 'form-check-input', 'data-toggle' => 'toggle']) !!}
        {!! Form::label('is_published', 'Published', ['class' => 'form-check-label ml-3']) !!} {!! add_help('Players who get to an unpublished episode see "To be continued", and carry on once it\'s published.') !!}
    </div>
    <div class="text-right mb-3">{!! Form::submit('Save', ['class' => 'btn btn-primary']) !!}</div>
    {!! Form::close() !!}

    <h2>Pages</h2>
    @if ($players)
        <p>{{ $players }} {{ $players == 1 ? 'player is' : 'players are' }} on this episode right now.</p>
    @endif
    @if ($episode->pages->count())
        <p>Drag to change the order.</p>
        <div class="story-sort mb-3" data-type="pages">
            @foreach ($episode->pages as $page)
                @php
                    $speaker = $page->speaker ? $page->sprites->firstWhere('position', $page->speaker)?->sprite->set : null;
                @endphp
                <div class="story-page-row" data-id="{{ $page->id }}">
                    <a class="fas fa-arrows-alt-v handle" href="#" aria-label="Drag to reorder"></a>
                    <div class="story-page-thumb" @if ($page->background) style="background-image: url('{{ $page->background->imageUrl }}')" @endif></div>
                    <div class="story-page-text">
                        <a href="{{ $page->adminUrl }}">Page {{ $loop->iteration }}</a>
                        @if ($speaker)
                            <strong style="color: {{ $speaker->color }}">{{ $speaker->name }}</strong>
                        @endif
                        <span class="d-block text-truncate">{{ $page->text ?: 'No dialogue yet' }}</span>
                        <small>
                            {{ collect([$page->choices->count() ? $page->choices->count() . ' ' . Str::plural('choice', $page->choices->count()) : null, $page->collect_type ? 'Collect' : null, $page->music_action == 'begin' ? 'Begins ' . $page->music?->name : null, $page->music_action == 'end' ? 'Ends music' : null])->filter()->implode(' · ') }}
                        </small>
                    </div>
                    <a class="btn btn-sm btn-primary" href="{{ $page->adminUrl }}">Edit</a>
                </div>
            @endforeach
        </div>
    @else
        <p>There are no pages yet.</p>
    @endif
    <div class="d-flex flex-wrap justify-content-between story-actions mb-5">
        {!! Form::open(['url' => 'admin/story/pages/add/' . $episode->id]) !!}
        {!! Form::submit('Add Page', ['class' => 'btn btn-primary']) !!}
        {!! Form::close() !!}
        @if ($episode->pages->count())
            <a class="btn btn-secondary" href="{{ url('admin/story/preview/' . $storyline->id . '?page=' . $episode->pages->first()->id) }}"><i class="fas fa-play mr-1"></i> Preview Episode</a>
        @endif
    </div>

    {!! Form::open(['url' => 'admin/story/parts/episodes/delete/' . $episode->id, 'data-confirm' => 'Delete this episode and all of its pages? This can\'t be undone.', 'class' => 'text-right']) !!}
    {!! Form::submit('Delete Episode', ['class' => 'btn btn-danger']) !!}
    {!! Form::close() !!}
@endsection
