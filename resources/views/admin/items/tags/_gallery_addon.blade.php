<p>Users can attach this item to a gallery submission to give one {{ $kind }} in it extra XP. It's used up when staff give the XP, and returned if they don't.</p>
<div class="form-group">
    {!! Form::label('xp', 'XP') !!}
    {!! Form::number('xp', $tag->getData()['xp'], ['class' => 'form-control', 'min' => 1, 'max' => \App\Services\XpService::MAX_XP, 'step' => 1, 'required']) !!}
</div>
