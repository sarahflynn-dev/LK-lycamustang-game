<p>This item is used up when a player cares for a horse on their herd page.</p>
<div class="form-group">
    {!! Form::label('action', 'Used To') !!}
    {!! Form::select('action', $actions, $tag->getData()['action'], ['class' => 'form-control', 'placeholder' => 'Pick one', 'required']) !!}
</div>
