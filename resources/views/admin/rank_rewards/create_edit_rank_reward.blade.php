@extends('admin.layout')

@section('admin-title')
    Rank Rewards
@endsection

@section('admin-content')
    {!! breadcrumbs([
        'Admin Panel' => 'admin',
        'Rank Rewards' => 'admin/rank-rewards',
        ($rankReward->id ? 'Edit' : 'Create') . ' Rank Reward' => $rankReward->id ? 'admin/rank-rewards/edit/' . $rankReward->id : 'admin/rank-rewards/create',
    ]) !!}

    <h1>{{ $rankReward->id ? 'Edit' : 'Create' }} Rank Reward
        @if ($rankReward->id)
            <a href="#" class="btn btn-danger float-right delete-rank-reward-button">Delete Rank Reward</a>
        @endif
    </h1>

    @if ($rankReward->id && $rankReward->last_rewarded_at)
        <p class="text-muted">Last given {!! pretty_date($rankReward->last_rewarded_at) !!}.</p>
    @endif

    {!! Form::open(['url' => $rankReward->id ? 'admin/rank-rewards/edit/' . $rankReward->id : 'admin/rank-rewards/create']) !!}

    <div class="form-group">
        {!! Form::label('name', 'Name') !!} {!! add_help('Only staff see this.') !!}
        {!! Form::text('name', old('name', $rankReward->name), ['class' => 'form-control']) !!}
    </div>

    <div class="row">
        <div class="col-md-6 form-group">
            {!! Form::label('rank_id', 'Rank') !!}
            {!! Form::select('rank_id', $ranks, old('rank_id', $rankReward->rank_id), ['class' => 'form-control']) !!}
        </div>
        <div class="col-md-6 form-group">
            {!! Form::label('reward_time', 'How Often') !!} {!! add_help('Weekly rewards go out on Mondays and monthly ones on the 1st, at midnight UTC.') !!}
            {!! Form::select('reward_time', \App\Models\Rank\RankReward::TIMES, old('reward_time', $rankReward->reward_time ?? 2), ['class' => 'form-control']) !!}
        </div>
    </div>

    <div class="form-group">
        {!! Form::checkbox('is_active', 1, $rankReward->is_active, ['class' => 'form-check-input', 'data-toggle' => 'toggle']) !!}
        {!! Form::label('is_active', 'Active', ['class' => 'form-check-label ml-3']) !!} {!! add_help('Inactive rewards aren\'t given out.') !!}
    </div>

    <h3>Rewards</h3>
    <p>Every member of the rank gets these each time. Loot tables are rolled separately for each member.</p>
    @include('widgets._loot_select', ['loots' => $rankReward->rewards, 'showLootTables' => true, 'showRaffles' => true, 'showGenos' => true])

    <div class="text-right">
        {!! Form::submit($rankReward->id ? 'Save' : 'Create', ['class' => 'btn btn-primary']) !!}
    </div>

    {!! Form::close() !!}

    @include('widgets._loot_select_row', ['showLootTables' => true, 'showRaffles' => true, 'showGenos' => true])
@endsection

@section('scripts')
    @parent
    @include('js._loot_js', ['showLootTables' => true, 'showRaffles' => true, 'showGenos' => true])
    <script>
        $(document).ready(function() {
            $('.delete-rank-reward-button').on('click', function(e) {
                e.preventDefault();
                loadModal("{{ url('admin/rank-rewards/delete') }}/{{ $rankReward->id }}", 'Delete Rank Reward');
            });
        });
    </script>
@endsection
