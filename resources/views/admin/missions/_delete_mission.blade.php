@if ($mission)
    {!! Form::open(['url' => 'admin/data/missions/delete/' . $mission->id]) !!}

    <p>You are about to delete the mission <strong>{{ $mission->name }}</strong>. This is not reversible. If submissions exist under this mission, you will not be able to delete it.</p>
    <p>Are you sure you want to delete <strong>{{ $mission->name }}</strong>?</p>

    <div class="text-right">
        {!! Form::submit('Delete Mission', ['class' => 'btn btn-danger']) !!}
    </div>

    {!! Form::close() !!}
@else
    Invalid mission selected.
@endif
