{{-- A mustang's or handler's level, XP and how close the next level is --}}
@php $progress = $character->xpProgress; @endphp
<div class="xp-progress">
    <div>
        <strong>{{ $progress['level']->name ?? 'No level' }}</strong>
        <span class="small text-muted">{{ number_format($character->xp) }}{{ $progress['next'] ? ' / ' . number_format($progress['next']->xp) : '' }} XP</span>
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
