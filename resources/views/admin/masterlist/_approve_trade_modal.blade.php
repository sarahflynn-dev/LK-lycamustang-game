{!! Form::open(['url' => 'admin/masterlist/trade/' . $trade->id]) !!}
<p>This will process the trade between {!! $trade->sender->displayName !!} and {!! $trade->recipient->displayName !!} immediately. Please enter the transfer cooldown period for each mustang in days (the fields have been pre-filled with the default cooldown value).</p>
@foreach ($trade->getMustangData() as $mustang)
    <div class="form-group">
        <label for="cooldowns[{{ $mustang->id }}]">Cooldown for {!! $mustang->displayName !!} (Number of Days)</label>
        {!! Form::text('cooldowns[' . $mustang->id . ']', $cooldown, ['class' => 'form-control']) !!}
    </div>
@endforeach
<div class="text-right">
    {!! Form::submit('Approve', ['class' => 'btn btn-success', 'name' => 'action']) !!}
</div>
{!! Form::close() !!}
