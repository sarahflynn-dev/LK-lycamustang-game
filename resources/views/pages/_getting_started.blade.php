{{-- The first things for a new player to try. See App\Services\GettingStarted --}}
<section class="dashboard-section mb-4">
    <div class="dashboard-section-head">
        <h2>Getting Started</h2>
        <div class="dashboard-section-links">
            {!! Form::open(['url' => 'getting-started/hide']) !!}
            <button type="submit" class="btn btn-link btn-sm p-0">Hide this list</button>
            {!! Form::close() !!}
        </div>
    </div>
    <div class="dashboard-rows">
        @foreach ($steps as $step)
            <a href="{{ url($step['url']) }}" class="dashboard-row">
                <span class="dashboard-row-text">
                    <strong><i class="fas {{ $step['done'] ? 'fa-circle-check text-success' : 'fa-circle-dot' }} fa-fw dashboard-row-icon" aria-hidden="true"></i>{{ $step['title'] }}<span class="sr-only">{{ $step['done'] ? ' (done)' : ' (to do)' }}</span></strong>
                    <small>{{ $step['done'] ? 'Done' : $step['text'] }}</small>
                </span>
                <i class="fas fa-chevron-right dashboard-chevron" aria-hidden="true"></i>
            </a>
        @endforeach
    </div>
</section>
