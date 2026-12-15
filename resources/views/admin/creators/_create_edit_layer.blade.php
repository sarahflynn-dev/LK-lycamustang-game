{!! Form::open(['url' => $layer->id ? 'admin/data/creators/layer/edit/' . $layer->id : 'admin/data/creators/layer/create/' . $option->id, 'files' => true]) !!}

<div class="form-group">
    {!! Form::label('name', 'Name (Optional)') !!} {!! add_help('Members see colour and detail layer names next to their colour pickers, such as "Iris" or "Freckles". Left empty, the file name is used.') !!}
    {!! Form::text('name', $layer->name, ['class' => 'form-control', 'maxlength' => 100]) !!}
</div>

<div class="form-group">
    {!! Form::label('type', 'Type') !!}
    {!! Form::select('type', \App\Models\CharacterCreator\Layer::TYPES, $layer->type, ['class' => 'form-control']) !!}
</div>

@if ($layer->imageUrl)
    <div class="creator-stage creator-stage-sm creator-layer-modal mb-2"><img src="{{ $layer->imageUrl }}" alt=""></div>
@endif

<div class="form-group">
    {!! Form::label('image', $layer->id ? 'Replace Image (Optional)' : 'Image') !!}
    <div>{!! Form::file('image', ['accept' => 'image/png,image/gif']) !!}</div>
    <div class="small text-muted">Transparent PNG or GIF, up to 3000 by 3000 pixels and 4 MB. Colour and detail layers must be white.</div>
</div>

@if ($layer->id)
    <div class="form-check mb-3">
        {!! Form::checkbox('delete', 1, false, ['class' => 'form-check-input', 'id' => 'delete-layer']) !!}
        {!! Form::label('delete-layer', 'Delete this layer', ['class' => 'form-check-label text-danger']) !!}
    </div>
@endif

<div class="text-right">
    {!! Form::submit($layer->id ? 'Save' : 'Add Layer', ['class' => 'btn btn-primary']) !!}
</div>

{!! Form::close() !!}
