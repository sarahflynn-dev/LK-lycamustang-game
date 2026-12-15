@extends('admin.layout')

@section('admin-title')
    Rank Rewards
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'Rank Rewards' => 'admin/rank-rewards']) !!}

    <h1>Rank Rewards</h1>

    <p>Rank rewards go to every member of a rank each day, week (Mondays) or month (the 1st), at midnight UTC. Members who are banned or have deactivated their account are skipped. A new reward, or one just switched on, first pays out at the start of the next day, week or month.</p>

    <div class="text-right mb-3">
        <a class="btn btn-primary" href="{{ url('admin/rank-rewards/create') }}"><i class="fas fa-plus"></i> Create New Rank Reward</a>
    </div>

    @if (!count($rankRewards))
        <p>No rank rewards found.</p>
    @else
        {!! $rankRewards->render() !!}
        <table class="table table-sm">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Rank</th>
                    <th>How Often</th>
                    <th>Rewards</th>
                    <th>Last Given</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rankRewards as $rankReward)
                    <tr>
                        <td>
                            @if (!$rankReward->is_active)
                                <i class="fas fa-pause-circle text-muted" data-toggle="tooltip" title="Inactive: not being given out"></i>
                            @endif
                            {{ $rankReward->name }}
                        </td>
                        <td>{!! $rankReward->rank ? $rankReward->rank->displayName : '<span class="text-danger">Deleted rank</span>' !!}</td>
                        <td>{{ $rankReward->timeText }}</td>
                        <td class="small">{!! createRewardsString($rankReward->rewardAssets) !!}</td>
                        <td class="small">{!! $rankReward->last_rewarded_at ? pretty_date($rankReward->last_rewarded_at) : '-' !!}</td>
                        <td class="text-right"><a href="{{ $rankReward->editUrl }}" class="btn btn-primary btn-sm">Edit</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        {!! $rankRewards->render() !!}
        <div class="text-center mt-4 small text-muted">{{ $rankRewards->total() }} result{{ $rankRewards->total() == 1 ? '' : 's' }} found.</div>
    @endif
@endsection
