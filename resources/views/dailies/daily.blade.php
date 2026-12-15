@extends('dailies.layout')

@section('dailies-title')
    {{ $daily->name }}
@endsection

@section('dailies-content')
    {!! breadcrumbs([ucfirst(__('dailies.dailies')) => __('dailies.dailies'), $daily->name => $daily->url]) !!}

    <h1>
        @if (!$daily->is_active)
            <i class="fas fa-eye-slash" data-toggle="tooltip" title="Hidden from members. Only staff can see this page."></i>
        @endif
        {{ $daily->name }}
    </h1>

    @if ($daily->hasFee)
        <p>
            <span class="badge badge-warning"><i class="fas fa-coins mr-1"></i>Costs {!! $daily->currency->display($daily->fee) !!} to play</span>
            @if (Auth::check() && !$canAfford)
                <span class="badge badge-secondary">You don't have enough {{ $daily->currency->name }}.</span>
            @endif
        </p>
    @endif

    @if ($daily->type == 'Wheel' && $daily->wheel)
        @include('dailies._wheel_daily', ['wheel' => $daily->wheel])
    @else
        @include('dailies._button_daily')
    @endif
@endsection
