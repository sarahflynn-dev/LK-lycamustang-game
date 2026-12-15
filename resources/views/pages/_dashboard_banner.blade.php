{{-- The Home banner: a welcome, what needs an answer, and wild mustang sightings --}}
@php
    $waiting = collect([
        $dashboard['transfers'] ? $dashboard['transfers'] . ' ' . ($dashboard['transfers'] == 1 ? 'transfer' : 'transfers') : null,
        $dashboard['trades'] ? $dashboard['trades'] . ' ' . ($dashboard['trades'] == 1 ? 'trade' : 'trades') : null,
    ])->filter();
    // With nothing to answer: the date and time at the LCRF Research Center (New York time, like the nav clock). site.js keeps it current.
    $lcrfNow = Carbon\Carbon::now('America/New_York');
    $lcrfLine = 'It is ' . $lcrfNow->format('l, F j, Y') . ' at the LCRF Research Center. The time is ' . $lcrfNow->format('g:i A T') . '.';
@endphp
@component('layouts._page_banner', [
    'banner' => 'home',
    'title' => 'Welcome, <span class="text-rust">' . e(Auth::user()->name) . '</span>!',
    'subtitle' => $waiting->count() ? 'You have ' . $waiting->implode(' and ') . ' to answer' : '<span class="lcrf-clock">' . e($lcrfLine) . '</span>',
])
    @slot('aside')
        <div class="banner-card">
            <div class="banner-card-icon"><i class="fas fa-binoculars" aria-hidden="true"></i></div>
            <div class="banner-card-body">
                <div class="d-flex align-items-baseline justify-content-between">
                    <h2 class="banner-card-title">Wild mustang sightings</h2>
                    <a href="{{ url('sightings') }}" class="banner-card-link">View all</a>
                </div>
                @if ($sightings->count())
                    <p class="mb-0">{{ $sightings->count() }} wild {{ $sightings->count() == 1 ? 'mustang is' : 'mustangs are' }} in the area right now. <a href="{{ url('sightings') }}">Go and look</a>.</p>
                @else
                    <p class="mb-0">No wild mustangs are in the area right now. Check back soon.</p>
                @endif
            </div>
        </div>
    @endslot
@endcomponent
