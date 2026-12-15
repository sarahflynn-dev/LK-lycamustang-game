@extends('admin.story._layout')

@section('admin-title')
    Story Backgrounds
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'Backgrounds' => 'admin/story/backgrounds']) !!}
    <h1>Backgrounds</h1>
    <p>Wide images work best, such as 1920 x 1080. Phones show a taller frame, so keep anything important near the middle. Credits are shown on the pages of storylines that use the art.</p>

    <div class="card mb-4">
        <div class="card-body">
            <h5 class="card-title">Add a Background</h5>
            {!! Form::open(['url' => 'admin/story/backgrounds', 'files' => true]) !!}
            <div class="row">
                <div class="col-md-6 form-group">
                    {!! Form::label('newName', 'Name') !!}
                    {!! Form::text('name', null, ['class' => 'form-control', 'id' => 'newName', 'maxlength' => 100, 'required']) !!}
                </div>
                <div class="col-md-6 form-group">
                    {!! Form::label('newCredit', 'Credit (Optional)') !!}
                    {!! Form::text('credit', null, ['class' => 'form-control', 'id' => 'newCredit', 'maxlength' => 191, 'placeholder' => 'Art by...']) !!}
                </div>
            </div>
            @include('admin.story._file', ['name' => 'image', 'label' => 'Image', 'required' => true, 'help' => 'PNG, JPG or WebP, up to 10MB.'])
            <div class="text-right">{!! Form::submit('Add', ['class' => 'btn btn-primary']) !!}</div>
            {!! Form::close() !!}
        </div>
    </div>

    @include('admin.story._search')
    {!! $backgrounds->render() !!}
    <div class="story-grid story-grid-wide mb-3">
        @forelse ($backgrounds as $background)
            <div class="card story-tile">
                <img class="story-tile-scene" src="{{ $background->imageUrl }}" alt="" loading="lazy" />
                <div class="story-tile-text">
                    <strong>{{ $background->name }}</strong>
                    @if ($background->credit)
                        <small>{{ $background->credit }}</small>
                    @endif
                    <a data-toggle="collapse" href="#background{{ $background->id }}" role="button" aria-expanded="false">Edit</a>
                    <div class="collapse w-100" id="background{{ $background->id }}">
                        {!! Form::open(['url' => 'admin/story/backgrounds/' . $background->id, 'files' => true]) !!}
                        <div class="form-group"><input type="text" name="name" value="{{ $background->name }}" class="form-control" maxlength="100" required aria-label="Name"></div>
                        <div class="form-group"><input type="text" name="credit" value="{{ $background->credit }}" class="form-control" maxlength="191" placeholder="Credit" aria-label="Credit"></div>
                        @include('admin.story._file', ['name' => 'image', 'label' => 'Replace Image'])
                        <div class="text-right">{!! Form::submit('Save', ['class' => 'btn btn-sm btn-primary']) !!}</div>
                        {!! Form::close() !!}
                        {!! Form::open(['url' => 'admin/story/library/backgrounds/delete/' . $background->id, 'data-confirm' => 'Delete this background? This can\'t be undone.', 'class' => 'text-right mt-2']) !!}
                        {!! Form::submit('Delete', ['class' => 'btn btn-sm btn-danger']) !!}
                        {!! Form::close() !!}
                    </div>
                </div>
            </div>
        @empty
            <p>No backgrounds found.</p>
        @endforelse
    </div>
    {!! $backgrounds->render() !!}
@endsection
