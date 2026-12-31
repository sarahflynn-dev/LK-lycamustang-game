@extends('admin.layout')

@section('admin-title')
    Approval Queue
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'Approval Queue' => 'admin/queue']) !!}

    <h1>Approval Queue</h1>
    <p>Everything waiting for you, oldest first. You can get an email or a phone alert when something new comes in: set it up in <a href="{{ url('account/settings#approval-alerts') }}">your settings</a>.</p>

    @if ($kinds->isEmpty())
        <div class="alert alert-info">Your rank doesn't give you any review queues.</div>
    @else
        <ul class="nav nav-pills mb-3">
            <li class="nav-item"><a class="nav-link {{ $kind ? '' : 'active' }}" href="{{ url('admin/queue') }}">All ({{ $kinds->sum('count') }})</a></li>
            @foreach ($kinds->where('count', '>', 0) as $key => $row)
                <li class="nav-item"><a class="nav-link {{ $kind == $key ? 'active' : '' }}" href="{{ url('admin/queue?kind=' . $key) }}">{{ $row['title'] }} ({{ $row['count'] }})</a></li>
            @endforeach
        </ul>

        @if ($items->total())
            <div class="dashboard-section">
                <div class="dashboard-rows approval-rows">
                    @foreach ($items as $item)
                        <div class="dashboard-row">
                            <span class="dashboard-row-text">
                                <strong>{{ $item['title'] }}</strong>
                                <small>{{ $item['kind'] }}{!! $item['user'] ? ' from ' . $item['user']->displayName : '' !!}</small>
                            </span>
                            @if ($item['date'])
                                <span class="queue-age" title="{{ Carbon\Carbon::parse($item['date'])->format('M j, Y g:i A') }}"><i class="far fa-clock" aria-hidden="true"></i> {{ Carbon\Carbon::parse($item['date'])->diffForHumans() }}</span>
                            @endif
                            <a href="{{ $item['url'] }}" class="btn btn-outline-primary queue-button">Review</a>
                        </div>
                    @endforeach
                </div>
            </div>
            {!! $items->render() !!}
        @else
            <p>Nothing is waiting.</p>
        @endif
    @endif
@endsection
