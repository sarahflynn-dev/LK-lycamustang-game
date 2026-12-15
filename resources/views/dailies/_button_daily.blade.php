<div class="text-center">
    @if ($daily->has_image)
        <img src="{{ $daily->dailyImageUrl }}" class="mw-100 mb-3" alt="{{ $daily->name }}" />
    @endif
    @if ($daily->parsed_description)
        <div class="parsed-text">{!! $daily->parsed_description !!}</div>
    @endif
</div>

@if (Auth::check())
    <div class="text-center mt-3">
        {!! Form::open(['url' => $daily->url, 'class' => 'd-inline-block daily-collect-form']) !!}
        @if ($daily->has_button_image)
            <button type="submit" class="btn daily-image-button" @disabled(!$canRoll) aria-label="Collect reward">
                <img src="{{ $daily->buttonImageUrl }}" class="w-100" style="max-width: 200px;" alt="Collect reward" />
            </button>
        @else
            <button type="submit" class="btn btn-primary btn-lg" @disabled(!$canRoll)>
                <i class="fas fa-gift mr-1"></i>{{ $canRoll ? 'Collect Reward!' : ($finished ? 'All collected' : 'Collected') }}
            </button>
        @endif
        {!! Form::close() !!}
    </div>
@endif

@include('dailies._status')

@if ($daily->progress_display != 'none')
    @php
        $currentStep = $timer->step ?? 0;
        $stepRewards = $daily->rewards->where('step', '>', 0)->sortBy('step')->groupBy('step');
    @endphp
    @if ($stepRewards->count())
        <div class="card mt-4 daily-progress">
            <div class="card-header">
                <h4 class="mb-0">Progress ({{ min($currentStep, $daily->maxStep) }}/{{ $daily->maxStep }})
                    {!! add_help($daily->is_streak ? 'Progress starts over if you miss a ' . (['daily' => 'day', 'weekly' => 'week', 'monthly' => 'month', 'yearly' => 'year'][$daily->daily_timeframe] ?? 'day') . '.' : 'Progress is kept even if you miss some.') !!}
                </h4>
            </div>
            <div class="card-body">
                <div class="row">
                    @foreach ($stepRewards as $step => $rewards)
                        @php $unlocked = $step <= $currentStep; @endphp
                        <div class="col-lg-2 col-md-3 col-4 mb-3">
                            <div class="daily-step {{ $unlocked ? 'unlocked' : 'locked' }} h-100">
                                <div class="daily-step-head">
                                    <i class="fas {{ $unlocked ? 'fa-unlock' : 'fa-lock' }} mr-1"></i>{{ $step }}
                                </div>
                                <div class="daily-step-body">
                                    @if ($daily->progress_display == 'all' || $unlocked)
                                        @foreach ($rewards as $reward)
                                            <div class="daily-reward">
                                                @if ($reward->rewardImage)
                                                    <img src="{{ $reward->rewardImage }}" alt="{{ $reward->rewardName }}" />
                                                @endif
                                                <div>{{ $reward->quantity }}× {{ $reward->rewardName }}</div>
                                            </div>
                                        @endforeach
                                    @else
                                        <span class="text-muted">?</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif
@endif
