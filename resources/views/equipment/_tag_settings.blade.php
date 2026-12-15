<h3>Size</h3>

<p>Choose who this fits. Players can only equip it on someone of the right size.</p>

<div class="form-group">
    @foreach (config('lorekeeper.equipment.wearers') as $key => $wearer)
        <div class="custom-control custom-checkbox">
            {!! Form::checkbox('sizes[]', $key, in_array($key, $tag->getData()), ['class' => 'custom-control-input', 'id' => 'size-' . $key]) !!}
            {!! Form::label('size-' . $key, $wearer['size'] . ' (fits ' . $wearer['name'] . ')', ['class' => 'custom-control-label']) !!}
        </div>
    @endforeach
</div>
