@extends('admin.story._layout')

@section('admin-title')
    Story Music & Sounds
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'Music & Sounds' => 'admin/story/tracks']) !!}
    <h1>Music & Sounds</h1>
    <p>Music loops until a page begins another track or ends it, and fades out by itself. Sounds play once when a page opens. Credits are shown on the pages of storylines that use them.</p>

    <ul class="nav nav-tabs mb-4">
        <li class="nav-item"><a class="nav-link {{ $type == 'music' ? 'active' : '' }}" href="{{ url('admin/story/tracks') }}">Music</a></li>
        <li class="nav-item"><a class="nav-link {{ $type == 'sound' ? 'active' : '' }}" href="{{ url('admin/story/tracks?type=sound') }}">Sounds</a></li>
    </ul>

    <div class="card mb-4">
        <div class="card-body">
            <h5 class="card-title">Add {{ $type == 'music' ? 'Music' : 'a Sound' }}</h5>
            {!! Form::open(['url' => 'admin/story/tracks', 'files' => true]) !!}
            {!! Form::hidden('type', $type) !!}
            <div class="row">
                <div class="col-md-5 form-group">
                    {!! Form::label('newName', 'Name') !!}
                    {!! Form::text('name', null, ['class' => 'form-control', 'id' => 'newName', 'maxlength' => 100, 'required']) !!}
                </div>
                <div class="col-md-5 form-group">
                    {!! Form::label('newCredit', 'Credit (Optional)') !!}
                    {!! Form::text('credit', null, ['class' => 'form-control', 'id' => 'newCredit', 'maxlength' => 191, 'placeholder' => 'Music by...']) !!}
                </div>
                <div class="col-md-2 form-group">
                    {!! Form::label('newVolume', 'Volume') !!} {!! add_help('From 0 to 100.') !!}
                    {!! Form::number('volume', 70, ['class' => 'form-control', 'id' => 'newVolume', 'min' => 0, 'max' => 100, 'required']) !!}
                </div>
            </div>
            @include('admin.story._file', ['name' => 'file', 'label' => 'File', 'required' => true, 'accept' => '.mp3,.ogg,.m4a,.wav', 'help' => 'MP3, OGG, M4A or WAV, up to 30MB. MP3 works in every browser.'])
            <div class="text-right">{!! Form::submit('Add', ['class' => 'btn btn-primary']) !!}</div>
            {!! Form::close() !!}
        </div>
    </div>

    @include('admin.story._search')
    {!! $tracks->render() !!}
    @forelse ($tracks as $track)
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex flex-wrap align-items-center story-track">
                    <div class="flex-grow-1">
                        <strong>{{ $track->name }}</strong>
                        <small class="d-block">{{ $track->credit ? $track->credit . ' · ' : '' }}Volume {{ $track->volume }}</small>
                    </div>
                    <audio controls preload="none" src="{{ $track->url }}" data-volume="{{ $track->volume }}"></audio>
                    <a data-toggle="collapse" href="#track{{ $track->id }}" role="button" aria-expanded="false">Edit</a>
                </div>
                <div class="collapse" id="track{{ $track->id }}">
                    {!! Form::open(['url' => 'admin/story/tracks/' . $track->id, 'files' => true, 'class' => 'mt-3']) !!}
                    <div class="row">
                        <div class="col-md-5 form-group"><input type="text" name="name" value="{{ $track->name }}" class="form-control" maxlength="100" required aria-label="Name"></div>
                        <div class="col-md-5 form-group"><input type="text" name="credit" value="{{ $track->credit }}" class="form-control" maxlength="191" placeholder="Credit" aria-label="Credit"></div>
                        <div class="col-md-2 form-group"><input type="number" name="volume" value="{{ $track->volume }}" class="form-control" min="0" max="100" required aria-label="Volume"></div>
                    </div>
                    @include('admin.story._file', ['name' => 'file', 'label' => 'Replace File', 'accept' => '.mp3,.ogg,.m4a,.wav'])
                    <div class="text-right">{!! Form::submit('Save', ['class' => 'btn btn-sm btn-primary']) !!}</div>
                    {!! Form::close() !!}
                    {!! Form::open(['url' => 'admin/story/library/tracks/delete/' . $track->id, 'data-confirm' => 'Delete this track? This can\'t be undone.', 'class' => 'text-right mt-2']) !!}
                    {!! Form::submit('Delete', ['class' => 'btn btn-sm btn-danger']) !!}
                    {!! Form::close() !!}
                </div>
            </div>
        </div>
    @empty
        <p>No {{ $type == 'music' ? 'music' : 'sounds' }} found.</p>
    @endforelse
    {!! $tracks->render() !!}
@endsection

@section('scripts')
    @parent
    <script>
        // Play each track as loud as players will hear it
        $('audio[data-volume]').each(function() {
            this.volume = $(this).data('volume') / 100;
        });
    </script>
@endsection
