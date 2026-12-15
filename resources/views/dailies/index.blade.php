@extends('dailies.layout')

@section('dailies-title')
    Index
@endsection

@section('dailies-content')
    {!! breadcrumbs([ucfirst(__('dailies.dailies')) => __('dailies.dailies')]) !!}

    <h1>{{ ucfirst(__('dailies.dailies')) }}</h1>
    <p>Rewards you can come back for regularly. Each one says how often you can collect it.</p>

    @if ($dailies->count())
        <div class="row shops-row">
            @foreach ($dailies as $daily)
                <div class="col-md-3 col-6 mb-3 text-center">
                    @if ($daily->has_image)
                        <div class="shop-image">
                            <a href="{{ $daily->url }}"><img src="{{ $daily->dailyImageUrl }}" alt="{{ $daily->name }}" /></a>
                        </div>
                    @endif
                    <div class="shop-name mt-1">
                        <a href="{{ $daily->url }}" class="h5 mb-0">
                            @if (!$daily->is_active)
                                <i class="fas fa-eye-slash" title="Hidden from members"></i>
                            @endif
                            {{ $daily->name }}
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <p class="text-muted">There aren't any {{ __('dailies.dailies') }} right now. Check back later!</p>
    @endif
@endsection
