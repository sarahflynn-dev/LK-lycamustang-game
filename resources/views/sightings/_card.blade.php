<a href="{{ $sighting->url }}" class="card sighting-card">
    <img src="{{ $sighting->imageUrl }}" alt="" />
    <span class="sighting-card-text">
        <strong>{{ $sighting->name }}</strong>
        <span class="badge sighting-{{ $sighting->rarity }}">{{ $sighting->rarityName }}</span>
        <small>{{ $sighting->status == 'caught' ? 'Caught ' . $sighting->caught_at->diffForHumans() : 'Spotted ' . $sighting->released_at?->diffForHumans() }}</small>
    </span>
</a>
