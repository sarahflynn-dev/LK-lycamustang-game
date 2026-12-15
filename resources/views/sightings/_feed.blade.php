{{-- Shown on the dashboard --}}
<div class="card mb-4">
    <div class="card-body">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h5 class="card-title mb-0">Wild Mustang Sightings</h5>
            <a href="{{ url('sightings') }}">View all</a>
        </div>
        @if ($sightings->count())
            <div class="sighting-grid">
                @foreach ($sightings as $sighting)
                    @include('sightings._card')
                @endforeach
            </div>
        @else
            <p class="mb-0">No wild mustangs are in the area right now. Check back soon.</p>
        @endif
    </div>
</div>
