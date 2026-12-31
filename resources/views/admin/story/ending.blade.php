@extends('admin.story._layout')

@section('admin-title')
    Edit Story Ending
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'Storylines' => 'admin/story/storylines', e($storyline->name) => $storyline->adminUrl, e($ending->name) => $ending->adminUrl]) !!}
    <h1>{{ $ending->name }}</h1>
    <p>{{ $ending->claims_count }} {{ Str::plural('player', $ending->claims_count) }} {{ $ending->claims_count == 1 ? 'has' : 'have' }} reached this ending.</p>

    {!! Form::model($ending, ['url' => 'admin/story/endings/edit/' . $ending->id, 'files' => true]) !!}
    <div class="form-group">
        {!! Form::label('name', 'Name') !!} {!! add_help('Players see this once they\'ve reached the ending.') !!}
        {!! Form::text('name', null, ['class' => 'form-control', 'maxlength' => 100, 'required']) !!}
    </div>
    <div class="form-group">
        {!! Form::label('description', 'Closing Text (Optional)') !!}
        {!! Form::textarea('description', null, ['class' => 'form-control', 'rows' => 4, 'maxlength' => 5000]) !!}
    </div>
    @if ($ending->image_hash)
        <img class="story-cover-thumb mb-2" src="{{ $ending->imageUrl }}" alt="Current picture" />
        <div class="custom-control custom-checkbox mb-2">
            {!! Form::checkbox('remove_image', 1, false, ['class' => 'custom-control-input', 'id' => 'remove_image']) !!}
            {!! Form::label('remove_image', 'Remove picture', ['class' => 'custom-control-label']) !!}
        </div>
    @endif
    @include('admin.story._file', ['name' => 'image', 'label' => 'Picture (Optional)', 'help' => 'Shown on the ending screen and in the endings gallery. Up to 10MB.'])

    <h3>Rewards</h3>
    <p>Each player gets these once, the first time they reach this ending.</p>
    @include('widgets._loot_select', ['loots' => $ending->rewards, 'showLootTables' => true, 'showRaffles' => false, 'showGenos' => true])
    <div class="text-right mb-4">{!! Form::submit('Save', ['class' => 'btn btn-primary']) !!}</div>
    {!! Form::close() !!}

    {!! Form::open(['url' => 'admin/story/parts/endings/delete/' . $ending->id, 'data-confirm' => 'Delete this ending? This can\'t be undone.', 'class' => 'text-right']) !!}
    {!! Form::submit('Delete Ending', ['class' => 'btn btn-danger']) !!}
    {!! Form::close() !!}

    @include('widgets._loot_select_row', ['showLootTables' => true, 'showRaffles' => false, 'showGenos' => true])
@endsection

@section('scripts')
    @parent
    @include('js._loot_js', ['showLootTables' => true, 'showRaffles' => false, 'showGenos' => true])
@endsection
