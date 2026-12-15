@if ($rankReward)
    {!! Form::open(['url' => 'admin/rank-rewards/delete/' . $rankReward->id]) !!}

    <p>You are about to delete the rank reward <strong>{{ $rankReward->name }}</strong>. This can't be undone. To pause it instead, untick Active on its edit page.</p>
    <p>Are you sure you want to delete <strong>{{ $rankReward->name }}</strong>?</p>

    <div class="text-right">
        {!! Form::submit('Delete Rank Reward', ['class' => 'btn btn-danger']) !!}
    </div>

    {!! Form::close() !!}
@else
    Invalid rank reward selected.
@endif
