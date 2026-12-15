@extends('admin.story._layout')

@section('admin-title')
    {{ $set->id ? 'Edit' : 'Create' }} Sprite Set
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'Sprite Sets' => 'admin/story/sprite-sets', $set->id ? e($set->name) : 'Create Sprite Set' => $set->id ? $set->adminUrl : 'admin/story/sprite-sets/create']) !!}
    <h1>{{ $set->id ? $set->name : 'Create Sprite Set' }}</h1>

    {!! Form::model($set, ['url' => 'admin/story/sprite-sets/' . ($set->id ? 'edit/' . $set->id : 'create'), 'files' => true]) !!}
    <div class="row">
        <div class="col-md-4 form-group">
            {!! Form::label('character_id', 'Character') !!} {!! add_help('One of the site\'s human characters. If they\'re deleted later, this set keeps working.') !!}
            {!! Form::select('character_id', $characters, null, ['class' => 'form-control', 'id' => 'storyCharacter', 'placeholder' => 'Choose a character']) !!}
        </div>
        <div class="col-md-5 form-group">
            {!! Form::label('name', 'Name in Stories') !!} {!! add_help('Shown above what they say.') !!}
            {!! Form::text('name', null, ['class' => 'form-control', 'maxlength' => 100, 'required', 'id' => 'storyName']) !!}
        </div>
        <div class="col-md-3 form-group">
            {!! Form::label('color', 'Name Color') !!}
            {!! Form::input('color', 'color', null, ['class' => 'form-control', 'required']) !!}
        </div>
    </div>
    @if (!$set->id)
        @include('admin.story._file', ['name' => 'image', 'label' => 'Default Sprite', 'required' => true, 'help' => 'A PNG or WebP with a see-through background works best. JPG also works. Up to 10MB.'])
    @endif
    <div class="text-right mb-4">
        {!! Form::submit($set->id ? 'Save' : 'Create', ['class' => 'btn btn-primary']) !!}
    </div>
    {!! Form::close() !!}

    @if ($set->id)
        <h2>Sprites</h2>
        <p>Add one for each expression or pose, such as Happy or Angry. For smooth changes, keep every image in a set the same size.</p>
        <div class="story-grid story-grid-wide mb-4">
            @foreach ($set->sprites as $sprite)
                <div class="card story-tile">
                    <img class="story-tile-sprite" src="{{ $sprite->imageUrl }}" alt="" loading="lazy" />
                    <div class="story-tile-text">
                        {!! Form::open(['url' => 'admin/story/sprite-sets/' . $set->id . '/sprites/' . $sprite->id, 'files' => true, 'class' => 'w-100']) !!}
                        <div class="form-group">
                            <input type="text" name="name" value="{{ $sprite->name }}" class="form-control" maxlength="50" required aria-label="Sprite name">
                        </div>
                        @include('admin.story._file', ['name' => 'image', 'label' => 'Replace Image'])
                        <div class="d-flex justify-content-between align-items-center">
                            @if ($sprite->is_default)
                                <span class="badge badge-primary">Default</span>
                            @else
                                <div class="custom-control custom-checkbox">
                                    {!! Form::checkbox('is_default', 1, false, ['class' => 'custom-control-input', 'id' => 'default' . $sprite->id]) !!}
                                    {!! Form::label('default' . $sprite->id, 'Make default', ['class' => 'custom-control-label']) !!}
                                </div>
                            @endif
                            {!! Form::submit('Save', ['class' => 'btn btn-sm btn-primary']) !!}
                        </div>
                        {!! Form::close() !!}
                        @if (!$sprite->is_default)
                            {!! Form::open(['url' => 'admin/story/library/sprites/delete/' . $sprite->id, 'data-confirm' => 'Delete this sprite? This can\'t be undone.', 'class' => 'align-self-end']) !!}
                            {!! Form::submit('Delete', ['class' => 'btn btn-sm btn-danger']) !!}
                            {!! Form::close() !!}
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        <h3>Add a Sprite</h3>
        {!! Form::open(['url' => 'admin/story/sprite-sets/' . $set->id . '/sprites', 'files' => true]) !!}
        <div class="row">
            <div class="col-md-5 form-group">
                {!! Form::label('spriteName', 'Name') !!}
                {!! Form::text('name', '', ['class' => 'form-control', 'id' => 'spriteName', 'maxlength' => 50, 'required', 'placeholder' => 'Happy']) !!}
            </div>
            <div class="col-md-7">
                @include('admin.story._file', ['name' => 'image', 'label' => 'Image', 'required' => true])
            </div>
        </div>
        <div class="text-right mb-4">{!! Form::submit('Add Sprite', ['class' => 'btn btn-primary']) !!}</div>
        {!! Form::close() !!}

        {!! Form::open(['url' => 'admin/story/library/sprite-sets/delete/' . $set->id, 'data-confirm' => 'Delete this set and all of its sprites? This can\'t be undone.', 'class' => 'text-right']) !!}
        {!! Form::submit('Delete Sprite Set', ['class' => 'btn btn-danger']) !!}
        {!! Form::close() !!}
    @endif
@endsection

@section('scripts')
    @parent
    <script>
        $('#storyCharacter').selectize({
            onChange: function(id) {
                // Start with the character's own name
                if (id && !$('#storyName').val()) $('#storyName').val(this.options[id].text.replace(/ \(#\d+\)$/, ''));
            }
        });
    </script>
@endsection
