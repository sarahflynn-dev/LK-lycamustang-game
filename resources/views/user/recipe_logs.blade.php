@extends('user.layout')

@section('profile-title')
    {{ $user->name }}'s Recipe Logs
@endsection

@section('profile-content')
    {!! breadcrumbs(['Users' => 'users', $user->name => $user->url, 'Recipe Logs' => $user->url . '/recipe-logs']) !!}

    <h1>
        {!! $user->displayName !!}'s Recipe Logs
    </h1>

    @if (!count($logs))
        <p>No recipes unlocked yet.</p>
    @else
        {!! $logs->render() !!}
        <div class="mb-4 logs-table">
            <div class="logs-table-header">
                <div class="row">
                    <div class="col-6 col-md-3">
                        <div class="logs-table-cell">Recipe</div>
                    </div>
                    <div class="col-6 col-md-2">
                        <div class="logs-table-cell">From</div>
                    </div>
                    <div class="col-6 col-md-5">
                        <div class="logs-table-cell">Log</div>
                    </div>
                    <div class="col-6 col-md-2">
                        <div class="logs-table-cell">Date</div>
                    </div>
                </div>
            </div>
            <div class="logs-table-body">
                @foreach ($logs as $log)
                    <div class="logs-table-row">
                        <div class="row flex-wrap">
                            <div class="col-6 col-md-3">
                                <div class="logs-table-cell">{!! $log->recipe ? $log->recipe->displayName : 'Deleted recipe' !!}</div>
                            </div>
                            <div class="col-6 col-md-2">
                                <div class="logs-table-cell">{!! $log->sender && $log->sender_id != $log->recipient_id ? $log->sender->displayName : '-' !!}</div>
                            </div>
                            <div class="col-6 col-md-5">
                                <div class="logs-table-cell">{{ $log->log }}</div>
                            </div>
                            <div class="col-6 col-md-2">
                                <div class="logs-table-cell">{!! pretty_date($log->created_at) !!}</div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
        {!! $logs->render() !!}
    @endif
@endsection
