@extends('admin.layout')

@section('admin-title')
    Game Setup
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'Game Setup' => 'admin/game-setup']) !!}
    <h1>Game Setup</h1>
    @php $left = $checks->flatten(1)->where('done', false)->count(); @endphp
    <p>What the game needs before players can do everything. {{ $left ? $left . ' ' . ($left == 1 ? 'thing is' : 'things are') . ' left to do.' : 'It\'s all done.' }} This page only checks, so nothing here changes your site.</p>

    @foreach ($checks as $group => $list)
        <section class="dashboard-section mb-4">
            <h2 class="h4">{{ $group }}</h2>
            <div class="dashboard-rows">
                @foreach ($list->sortBy('done') as $check)
                    <div class="dashboard-row">
                        <span class="dashboard-row-text">
                            <strong><i class="fas {{ $check['done'] ? 'fa-circle-check text-success' : 'fa-circle-exclamation text-primary' }} fa-fw dashboard-row-icon" aria-hidden="true"></i>{{ $check['title'] }}<span class="sr-only">{{ $check['done'] ? ' (done)' : ' (missing)' }}</span></strong>
                            <small>{{ $check['text'] }}</small>
                        </span>
                        @if ($check['url'])
                            <a href="{{ url($check['url']) }}" class="btn btn-sm {{ $check['done'] ? 'btn-outline-info' : 'btn-primary' }}">{{ $check['done'] ? 'View' : 'Set Up' }}<span class="sr-only"> {{ $check['title'] }}</span></a>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endforeach
@endsection
