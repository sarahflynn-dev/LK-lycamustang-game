@extends('home.layout')

@section('home-title')
    {{ $isOpen ? 'My Facility' : 'My Herd' }}
@endsection

@section('home-content')
    {!! breadcrumbs([$isOpen ? 'My Facility' : 'My Herd' => 'mustangs']) !!}

    @if ($isOpen)
        <h1>My Facility</h1>
        <div class="card mb-3">
            <div class="card-body xp-progress facility-progress">
                <div>
                    <strong>{{ Auth::user()->settings->facility_name ?? 'Your Facility' }}</strong>{{ $progress['level'] ? ' · ' . $progress['level']->name : '' }}
                    <span class="small text-muted">({{ number_format($progress['xp']) }} XP)</span>
                </div>
                @if ($progress['next'])
                    <div class="progress" role="progressbar" aria-valuenow="{{ $progress['percent'] }}" aria-valuemin="0" aria-valuemax="100" aria-label="Progress to {{ $progress['next']->name }}">
                        <div class="progress-bar" style="width: {{ $progress['percent'] }}%;"></div>
                    </div>
                    @if ($progress['next']->rewardText)
                        <div class="small text-muted mt-1">{{ $progress['next']->name }} reward: {!! $progress['next']->rewardText !!}</div>
                    @endif
                @endif
            </div>
        </div>
    @else
        <div class="herd-title">
            <h1>{{ Auth::user()->herdName ?? 'My Herd' }}</h1>
            <div class="dropdown" id="herdNameEdit">
                <button type="button" class="btn btn-link" data-toggle="dropdown" data-boundary="viewport" aria-haspopup="true" aria-expanded="false" aria-label="Edit herd name" title="Edit herd name"><i class="fas fa-pencil-alt" aria-hidden="true"></i></button>
                <div class="dropdown-menu herd-popover">
                    {!! Form::open(['url' => 'mustangs/herd']) !!}
                    {!! Form::label('herd_name', 'Herd Name') !!}
                    {!! Form::text('herd_name', Auth::user()->herdName, ['class' => 'form-control', 'maxlength' => 50, 'autocomplete' => 'off']) !!}
                    <div class="text-right mt-2">
                        {!! Form::submit('Save Name', ['class' => 'btn btn-primary btn-sm']) !!}
                    </div>
                    {!! Form::close() !!}
                </div>
            </div>
        </div>
    @endif

    <ul class="nav nav-tabs mb-3" role="tablist">
        @foreach (['herd' => 'Mustangs'] + ($isOpen ? ['breeding' => 'Breeding', 'facility' => 'Facility'] : ['facility' => 'Open a Facility']) as $key => $name)
            <li class="nav-item" role="presentation">
                <a class="nav-link {{ $tab == $key ? 'active' : '' }}" id="tab-{{ $key }}" href="{{ url('mustangs?tab=' . $key) }}" data-toggle="tab" data-target="#pane-{{ $key }}" role="tab" aria-controls="pane-{{ $key }}"
                    aria-selected="{{ $tab == $key ? 'true' : 'false' }}">{{ $name }}</a>
            </li>
        @endforeach
    </ul>

    <div class="tab-content">
        <div class="tab-pane {{ $tab == 'herd' ? 'active' : '' }}" id="pane-herd" role="tabpanel" aria-labelledby="tab-herd">
            @if ($mustangs->count())
                @include('home._mustang_list')
            @else
                <p>{{ $isOpen ? 'Your Facility has no mustangs yet.' : 'Your herd is empty.' }}</p>
            @endif
        </div>
        @if ($isOpen)
            <div class="tab-pane {{ $tab == 'breeding' ? 'active' : '' }}" id="pane-breeding" role="tabpanel" aria-labelledby="tab-breeding">
                @include('home._facility_breeding')
            </div>
        @endif
        <div class="tab-pane {{ $tab == 'facility' ? 'active' : '' }}" id="pane-facility" role="tabpanel" aria-labelledby="tab-facility">
            @include($isOpen ? 'home._facility_details' : 'home._facility_open')
        </div>
    </div>
@endsection

@section('scripts')
    @parent
    <script>
        $(document).ready(function() {
            $('#herdNameEdit').on('shown.bs.dropdown', function() {
                var input = document.getElementById('herd_name');
                input.focus({
                    preventScroll: true
                });
                input.select();
            });
        });
    </script>
@endsection
