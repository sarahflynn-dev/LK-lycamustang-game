@extends('admin.layout')

@section('admin-title')
    Dashboard
@endsection

@php
    $waitingTotal = $queues->sum('count');
    $waitingQueues = $queues->where('count', '>', 0);
    $clearQueues = $queues->where('count', 0);
    // How long the oldest item in a queue has waited: Today, Yesterday, or "6 days"
    $age = function ($date) {
        $date = Carbon\Carbon::parse($date);

        return $date->isToday() ? 'Today' : ($date->isYesterday() ? 'Yesterday' : $date->diffForHumans(null, Carbon\CarbonInterface::DIFF_ABSOLUTE));
    };
@endphp

@section('banner')
    @component('layouts._page_banner', [
        'banner' => 'admin',
        'breadcrumbs' => ['Admin Panel' => 'admin'],
        'title' => 'Admin Dashboard',
        'subtitle' => $waitingTotal ? $waitingTotal . ' ' . ($waitingTotal == 1 ? 'submission is' : 'submissions are') . ' waiting for review' : 'Nothing is waiting for review',
    ])
        @slot('aside')
            @if (Auth::user()->hasPower('edit_inventories'))
                <a href="{{ url('admin/grants/items') }}" class="btn btn-banner-light"><i class="fas fa-gift" aria-hidden="true"></i> Grant items</a>
            @endif
            @if (Auth::user()->hasPower('manage_news'))
                <a href="{{ url('admin/news/create') }}" class="btn btn-primary"><i class="far fa-newspaper" aria-hidden="true"></i> Post News</a>
            @endif
        @endslot
    @endcomponent
@endsection

@section('admin-content')
    <div class="row dashboard admin-dashboard">
        <div class="{{ Auth::user()->hasPower('edit_site_settings') ? 'col-xl-7' : 'col-12' }} mb-4">
            {{-- Queues, oldest first --}}
            <section class="dashboard-section">
                <div class="d-flex align-items-baseline justify-content-between">
                    <h2>Waiting for review</h2>
                    @if ($waitingTotal)
                        <a href="{{ url('admin/queue') }}" class="font-weight-bold">See everything</a>
                    @endif
                </div>
                @if ($queues->isEmpty())
                    <div class="alert alert-info">
                        Your rank doesn't give you any review queues. The sidebar shows what you can manage; if this seems wrong, ask a site administrator.
                    </div>
                @else
                    <div class="dashboard-rows">
                        @foreach ($waitingQueues as $queue)
                            <div class="dashboard-row">
                                <span class="dashboard-count">{{ $queue['count'] }}</span>
                                <span class="dashboard-row-text"><strong>{{ $queue['title'] }}</strong><small>{{ $queue['text'] }}</small></span>
                                @if ($queue['oldest'])
                                    <span class="queue-age {{ $loop->first ? 'text-primary' : '' }}" title="The oldest has waited since {{ Carbon\Carbon::parse($queue['oldest'])->format('M j, Y g:i A') }}">
                                        <i class="far fa-clock" aria-hidden="true"></i> {{ $age($queue['oldest']) }}
                                    </span>
                                @endif
                                <a href="{{ url($queue['url']) }}" class="btn {{ $loop->first ? 'btn-primary' : 'btn-outline-primary' }} queue-button">Review</a>
                            </div>
                        @endforeach
                        @if ($clearQueues->count())
                            <div class="dashboard-row">
                                <span class="dashboard-count queue-clear"><i class="fas fa-check-circle" aria-hidden="true"></i></span>
                                <span class="dashboard-row-text">
                                    <strong>All clear</strong>
                                    @php $clearNames = $clearQueues->pluck('title')->map(fn($title, $i) => $i ? strtolower($title) : $title)->values(); @endphp
                                    <small>{{ $clearNames->count() > 1 ? $clearNames->slice(0, -1)->implode(', ') . ' and ' . $clearNames->last() : $clearNames->first() }} {{ $clearNames->count() > 1 ? 'have' : 'has' }} nothing waiting.</small>
                                </span>
                            </div>
                        @endif
                    </div>
                @endif
            </section>

            {{-- Recent staff activity --}}
            <section class="dashboard-section">
                <div class="d-flex align-items-baseline justify-content-between">
                    <h2>Recent staff activity</h2>
                    @if (Auth::user()->hasPower('edit_site_settings') || Auth::user()->isAdmin)
                        <a href="{{ url('admin/logs') }}" class="font-weight-bold">View logs</a>
                    @endif
                </div>
                @forelse ($recentLogs as $log)
                    <div class="staff-activity">
                        <span class="staff-avatar" style="{{ $log->user?->rank?->color ? 'background-color: #' . $log->user->rank->color : '' }}" aria-hidden="true">{{ strtoupper(mb_substr($log->user?->name ?? '?', 0, 1)) }}</span>
                        <span class="staff-activity-text"><strong>{{ $log->user?->name ?? 'Deleted user' }}</strong> {!! lcfirst($log->action_details ?: $log->action) !!}</span>
                        <span class="staff-activity-time">{{ $log->created_at ? $log->created_at->diffForHumans(null, Carbon\CarbonInterface::DIFF_RELATIVE_TO_NOW, true) : '' }}</span>
                    </div>
                @empty
                    <p class="text-muted">No staff activity yet.</p>
                @endforelse
            </section>
        </div>

        @if (Auth::user()->hasPower('edit_site_settings'))
            <div class="col-xl-5">
                @include('admin._site_status')
            </div>
        @endif
    </div>
@endsection
