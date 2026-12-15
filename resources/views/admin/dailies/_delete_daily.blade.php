@if ($daily)
    {!! Form::open(['url' => 'admin/data/dailies/delete/' . $daily->id]) !!}

    <p>You are about to delete the {{ __('dailies.daily') }} <strong>{{ $daily->name }}</strong>, with everyone's progress on it. This can't be undone. To hide it from members instead, untick Active on its edit page.</p>
    <p>Are you sure you want to delete <strong>{{ $daily->name }}</strong>?</p>

    <div class="text-right">
        {!! Form::submit('Delete ' . ucfirst(__('dailies.daily')), ['class' => 'btn btn-danger']) !!}
    </div>

    {!! Form::close() !!}
@else
    Invalid {{ __('dailies.daily') }} selected.
@endif
