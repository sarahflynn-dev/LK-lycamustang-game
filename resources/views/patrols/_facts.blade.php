{{-- How long a patrol takes and what it needs --}}
<ul class="list-unstyled small patrol-facts">
    @if ($patrol->location)
        <li><i class="fas fa-location-dot fa-fw" aria-hidden="true"></i>{!! $patrol->location->displayName !!}</li>
    @endif
    <li><i class="fas fa-hourglass-half fa-fw" aria-hidden="true"></i>{{ $patrol->length }}</li>
    <li><i class="fas fa-bolt fa-fw" aria-hidden="true"></i>{{ $patrol->energy ? $patrol->energy . ' energy from each of your own horses' : 'No energy needed' }}</li>
    @if ($patrol->statName)
        <li><i class="fas fa-gauge-high fa-fw" aria-hidden="true"></i>{{ $patrol->statName }} check, difficulty {{ $patrol->difficulty }}</li>
    @endif
    @if ($patrol->rewardText)
        <li><i class="fas fa-gift fa-fw" aria-hidden="true"></i>{!! $patrol->rewardText !!}</li>
    @endif
</ul>
