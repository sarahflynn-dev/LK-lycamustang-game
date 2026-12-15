@if ($thing)
    {!! Form::open(['url' => $url]) !!}

    <p>You are about to delete the {!! $thing !!}. This can't be undone.</p>

    <div class="text-right">
        {!! Form::submit($button, ['class' => 'btn btn-danger']) !!}
    </div>

    {!! Form::close() !!}
@else
    Nothing to delete.
@endif
