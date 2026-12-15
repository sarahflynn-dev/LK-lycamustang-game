{{-- When the user can collect next. Needs $daily, $cooldown, $finished. --}}
<div class="text-center daily-status">
    <hr>
    @if (Auth::check())
        <small class="text-muted">
            @if ($daily->is_loop || $daily->type == 'Wheel')
                You can collect this {{ $daily->timeframeText }}.
            @elseif ($daily->maxStep > 1)
                You can collect this {{ $daily->timeframeText }} until you reach the last step.
            @else
                You can collect this once.
            @endif
            @if ($finished)
                <strong>You've collected everything here!</strong>
            @elseif ($cooldown)
                <strong>Next one {!! pretty_date($cooldown) !!}.</strong>
            @endif
            @if ($daily->is_timed_daily && $daily->end_at)
                Available until {!! format_date($daily->end_at) !!}.
            @endif
        </small>
    @else
        <div class="alert alert-info d-inline-block">You need to be logged in to collect {{ __('dailies.dailies') }}.</div>
    @endif
</div>
