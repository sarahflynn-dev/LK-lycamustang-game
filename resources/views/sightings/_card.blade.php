<a href="{{ $sighting->url }}" class="card sighting-card">
    <img src="{{ $sighting->imageUrl }}" alt="" />
    <span class="sighting-card-text">
        <strong>{{ $sighting->name }}</strong>
        <span class="badge sighting-{{ $sighting->rarity }}">{{ $sighting->rarityName }}</span>
        @if ($sighting->status == 'caught' && $sighting->claim_by)
            <small>{{ $sighting->pendingClaim ? 'Waiting for staff' : ($sighting->claim_by->isPast() ? 'Out of time' : $sighting->claim_by->diffForHumans(null, Carbon\CarbonInterface::DIFF_ABSOLUTE) . ' left to draw') }}</small>
        @else
            <small>{{ $sighting->status == 'caught' ? 'Caught ' . $sighting->caught_at->diffForHumans() : 'Spotted ' . $sighting->released_at?->diffForHumans() }}</small>
        @endif
    </span>
</a>
