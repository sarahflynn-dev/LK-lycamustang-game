@extends('home.layout')

@section('home-title')
    Trail Patrols
@endsection

@section('home-content')
    {!! breadcrumbs(['Trail Patrols' => 'patrols']) !!}
    <h1>Trail Patrols</h1>
    <p class="mb-1">Send a group of up to 2 horses &amp; 3 riders for up to {{ $limit }} {{ $limit == 1 ? 'patrol' : 'patrols simultaneously' }}.</p>
    <p class="small text-muted"><i class="fas fa-info" aria-hidden="true"></i> Trained horses with higher stats increase your reward yield.</p>

    @if ($runs->count())
        <h2>Your Patrols</h2>
        @foreach ($runs as $run)
            <div class="card mb-3" id="patrol-{{ $run->id }}">
                <div class="card-body">
                    <h3 class="h5">{{ $run->patrol->name }}</h3>
                    <p class="small text-muted mb-2">{!! $run->members !!}{{ $run->item ? ' · Using ' . $run->item->name : '' }}{{ $run->bonus ? ' · ' . $run->bonus . '% more rewards' : '' }}</p>
                    @if (!$run->isBack)
                        <p class="mb-0 patrol-wait" data-seconds="{{ now()->diffInSeconds($run->ends_at) + 1 }}"><i class="fas fa-hourglass-half mr-1" aria-hidden="true"></i>Back {!! pretty_date($run->ends_at) !!}</p>
                    @elseif ($run->event)
                        <p><strong>Something happened on the way:</strong></p>
                        <p>{!! nl2br(e($run->event->text)) !!}</p>
                        {!! Form::open(['url' => 'patrols/finish/' . $run->id, 'class' => 'patrol-choices', 'id' => null]) !!}
                        @foreach ($run->event->choices as $index => $choice)
                            <button type="submit" name="choice" value="{{ $index }}" class="btn btn-outline-info">
                                {{ $choice['name'] }}
                                @if ($choice['stat'])
                                    <span class="small">({{ \App\Models\Horse\HorseState::STATS[$choice['stat']] }}, {{ $service->chance($run, $choice['stat'], $choice['difficulty']) }}% chance)</span>
                                @endif
                            </button>
                        @endforeach
                        {!! Form::close() !!}
                    @else
                        <p>They're back!</p>
                        {!! Form::open(['url' => 'patrols/finish/' . $run->id, 'id' => null]) !!}
                        {!! Form::submit('See What They Found', ['class' => 'btn btn-primary']) !!}
                        {!! Form::close() !!}
                    @endif
                </div>
            </div>
        @endforeach
    @endif

    <h2>Where to Go</h2>
    @if ($patrols->isEmpty())
        <p>There aren't any trails to patrol yet. Check back soon.</p>
    @else
        @if ($runs->count() >= $limit)
            <div class="alert alert-info">You have as many patrols out as you can. Finish one to send another.</div>
        @endif
        <div class="patrol-cards">
            @foreach ($patrols as $patrol)
                <div class="card">
                    <div class="card-body d-flex flex-column">
                        <h3 class="h5 mb-1">{{ $patrol->name }}</h3>
                        @include('patrols._facts')
                        @if ($patrol->description)
                            <p>{{ Str::limit($patrol->description, 160) }}</p>
                        @endif
                        <div class="mt-auto">
                            @if ($runs->count() < $limit)
                                <a href="{{ url('patrols/' . $patrol->id) }}" class="btn btn-primary btn-sm">Pick a Group<span class="sr-only"> for {{ $patrol->name }}</span></a>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    @if ($recent->count())
        <h2>Recently Finished</h2>
        @foreach ($recent as $run)
            <div class="card mb-2">
                <div class="card-body">
                    <strong>{{ $run->patrol->name ?? 'A trail that\'s closed now' }}</strong> <span class="small text-muted">{!! pretty_date($run->finished_at) !!}</span>
                    @if (!$run->result['passed'])
                        <div>It was hard going, and they came back early.</div>
                    @endif
                    @isset($run->result['event'])
                        <div class="mt-1">{{ $run->result['event']['choice'] }}: {{ $run->result['event']['outcome'] ?: ($run->result['event']['passed'] ? 'It worked.' : 'It didn\'t work.') }}</div>
                    @endisset
                    <div class="mt-1">{!! $run->result['rewards'] ? 'Found ' . $run->result['rewards'] . '.' : 'Nothing found.' !!}</div>
                </div>
            </div>
        @endforeach
    @endif
@endsection

@section('scripts')
    @parent
    <script>
        $(document).ready(function() {
            // Refreshes the page when the next patrol gets back
            var waits = $('.patrol-wait').map(function() {
                return Number(this.dataset.seconds);
            }).get();
            if (waits.length && Math.min.apply(null, waits) < 86400) {
                setTimeout(function() {
                    location.reload();
                }, Math.min.apply(null, waits) * 1000);
            }
        });
    </script>
@endsection
