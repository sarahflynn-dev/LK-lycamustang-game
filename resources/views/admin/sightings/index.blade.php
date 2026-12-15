@extends('admin.layout')

@section('admin-title')
    Sightings
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'Sightings' => 'admin/sightings']) !!}
    <h1>Sightings</h1>
    <p>Add wild mustangs to the pool. Each Monday, {{ Settings::get('sightings_per_week') ?? 5 }} of them are picked at random for the <a href="{{ url('sightings') }}">Sightings feed</a>, or you can release them yourself.</p>
    @if (Auth::user()->hasPower('edit_site_settings'))
        <p>The weekly number, catch chance and cooldown are in <a href="{{ url('admin/settings') }}">Site Settings</a>.</p>
    @endif

    <div class="d-flex flex-wrap justify-content-end mb-3 sighting-actions">
        {!! Form::open(['url' => 'admin/sightings/release']) !!}
        <button type="submit" class="btn btn-secondary" {{ $counts['pool'] ?? 0 ? '' : 'disabled' }}>Release This Week's Sightings</button>
        {!! Form::close() !!}
        <a class="btn btn-primary" href="{{ url('admin/sightings/create') }}"><i class="fas fa-plus"></i> Add Sighting</a>
    </div>

    <ul class="nav nav-tabs mb-3">
        @foreach (App\Models\Sighting\Sighting::$statuses as $key => $name)
            <li class="nav-item">
                <a class="nav-link {{ $status == $key ? 'active' : '' }}" href="{{ url('admin/sightings/' . $key) }}">{{ $name }} ({{ $counts[$key] ?? 0 }})</a>
            </li>
        @endforeach
    </ul>

    @if ($status == 'caught')
        <p>Check that the player has uploaded their claim art or literature, then hand the mustang over. They'll receive it as a Geno with its details filled in.</p>
    @endif

    @forelse ($sightings as $sighting)
        <div class="card mb-3">
            <div class="card-body d-flex flex-wrap align-items-center sighting-row">
                <img src="{{ $sighting->imageUrl }}" alt="" />
                <div class="flex-grow-1">
                    <h5 class="mb-1">{!! $sighting->displayName !!} <span class="badge sighting-{{ $sighting->rarity }}">{{ $sighting->rarityName }}</span></h5>
                    <div>{{ $sighting->temperament }} {{ $sighting->breed }} {{ $sighting->sex }}</div>
                    <div>{{ $sighting->genotype }} &middot; {{ $sighting->phenotype }}{!! $sighting->anomaly ? ' &middot; ' . e($sighting->anomaly) : '' !!}</div>
                    @if ($sighting->user)
                        <div>Caught by {!! $sighting->user->displayName !!} {!! pretty_date($sighting->caught_at) !!}</div>
                    @endif
                </div>
                <div class="d-flex flex-wrap sighting-actions">
                    @if ($status == 'pool')
                        {!! Form::open(['url' => 'admin/sightings/release/' . $sighting->id]) !!}
                        {!! Form::submit('Release', ['class' => 'btn btn-sm btn-success']) !!}
                        {!! Form::close() !!}
                    @elseif ($status == 'caught')
                        {!! Form::open(['url' => 'admin/sightings/hand-over/' . $sighting->id]) !!}
                        {!! Form::submit('Hand Over', ['class' => 'btn btn-sm btn-success']) !!}
                        {!! Form::close() !!}
                        {!! Form::open(['url' => 'admin/sightings/return/' . $sighting->id, 'onsubmit' => "return confirm('Take this mustang back from the player and return it to the feed?')"]) !!}
                        {!! Form::submit('Return to Feed', ['class' => 'btn btn-sm btn-danger']) !!}
                        {!! Form::close() !!}
                    @elseif ($status == 'claimed' && $sighting->mustang)
                        <a href="{{ $sighting->mustang->url }}" class="btn btn-sm btn-secondary">View Horse</a>
                    @endif
                    @if ($status != 'claimed')
                        <a href="{{ url('admin/sightings/edit/' . $sighting->id) }}" class="btn btn-sm btn-secondary">Edit</a>
                    @endif
                    @if (in_array($status, ['pool', 'active']))
                        {!! Form::open(['url' => 'admin/sightings/delete/' . $sighting->id, 'onsubmit' => "return confirm('Delete this sighting? This cannot be undone.')"]) !!}
                        {!! Form::submit('Delete', ['class' => 'btn btn-sm btn-danger']) !!}
                        {!! Form::close() !!}
                    @endif
                </div>
            </div>
        </div>
    @empty
        <p>No mustangs here.</p>
    @endforelse
    {!! $sightings->render() !!}
@endsection
