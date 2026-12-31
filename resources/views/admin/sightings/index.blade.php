@extends('admin.layout')

@section('admin-title')
    Sightings
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'Sightings' => 'admin/sightings']) !!}
    <h1>Sightings</h1>
    <p>Add wild mustangs to the pool. Each Monday, {{ App\Helpers\Game::setting('sightings_per_week') }} of them are picked at random for the <a href="{{ url('sightings') }}">Sightings feed</a>, or you can release them yourself.</p>
    @if (Auth::user()->hasPower('edit_site_settings'))
        <p>The weekly number, catch chance, cooldown and drawing time are in <a href="{{ url('admin/game-settings') }}">Game Settings</a>.</p>
    @endif

    <div class="card mb-3">
        <div class="card-body">
            {!! Form::open(['url' => 'admin/sightings/gallery']) !!}
            <div class="form-group">
                {!! Form::label('sighting_gallery_id', 'Claim Art Gallery') !!}
                {!! Form::select('sighting_gallery_id', $galleries, $galleryId, ['class' => 'form-control']) !!}
                <small class="form-text text-muted">To claim a mustang they caught, players link a piece they submitted to this gallery. Each piece can only be used for one claim, ever.</small>
            </div>
            <div class="text-right">
                {!! Form::submit('Save', ['class' => 'btn btn-primary']) !!}
            </div>
            {!! Form::close() !!}
        </div>
    </div>

    <div class="d-flex flex-wrap justify-content-end mb-3 sighting-actions">
        {!! Form::open(['url' => 'admin/sightings/release']) !!}
        <button type="submit" class="btn btn-secondary" {{ $counts['pool'] ?? 0 ? '' : 'disabled' }}>Release This Week's Sightings</button>
        {!! Form::close() !!}
        <a class="btn btn-primary" href="{{ url('admin/sightings/create') }}"><i class="fas fa-plus"></i> Add Sighting</a>
    </div>

    <ul class="nav nav-tabs mb-3">
        @foreach (App\Models\Sighting\Sighting::$statuses as $key => $name)
            <li class="nav-item">
                <a class="nav-link {{ $status == $key ? 'active' : '' }}" href="{{ url('admin/sightings/' . $key) }}">{{ $name }} ({{ $counts[$key] ?? 0 }}{{ $key == 'caught' && $pending ? ', ' . $pending . ' to review' : '' }})</a>
            </li>
        @endforeach
    </ul>

    @if ($status == 'caught')
        <p>Once the player links their claim art, check it and approve the claim. The mustang is then added to their Genos with its details filled in. Rejecting lets them link a different piece.</p>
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
                    @if ($status == 'caught')
                        @if ($claim = $sighting->pendingClaim)
                            <div class="mt-1">
                                <strong>Claim art:</strong>
                                @if ($claim->submission)
                                    <a href="{{ $claim->submission->url }}" target="_blank">{{ $claim->submission->title }}</a>
                                    <span class="badge badge-{{ $claim->submission->status == 'Accepted' ? 'success' : 'secondary' }}">{{ $claim->submission->status }} in gallery</span>
                                @else
                                    <span class="text-muted">the piece was deleted</span>
                                @endif
                                {!! pretty_date($claim->created_at) !!}
                            </div>
                        @else
                            <div class="mt-1 text-muted">Waiting for the player to link claim art{!! $sighting->claim_by ? ', due ' . pretty_date($sighting->claim_by) : '' !!}.</div>
                        @endif
                    @endif
                </div>
                <div class="d-flex flex-wrap sighting-actions">
                    @if ($status == 'pool')
                        {!! Form::open(['url' => 'admin/sightings/release/' . $sighting->id]) !!}
                        {!! Form::submit('Release', ['class' => 'btn btn-sm btn-success']) !!}
                        {!! Form::close() !!}
                    @elseif ($status == 'caught')
                        @if ($sighting->pendingClaim)
                            {!! Form::open(['url' => 'admin/sightings/claims/' . $sighting->pendingClaim->id . '/approve', 'onsubmit' => "return confirm('Approve this claim? The mustang becomes a Geno for the player.')"]) !!}
                            {!! Form::submit('Approve', ['class' => 'btn btn-sm btn-success']) !!}
                            {!! Form::close() !!}
                            <button type="button" class="btn btn-sm btn-outline-danger" data-toggle="collapse" data-target="#reject-{{ $sighting->pendingClaim->id }}">Reject</button>
                        @endif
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
            @if ($status == 'caught' && $sighting->pendingClaim)
                <div class="collapse px-3 pb-3" id="reject-{{ $sighting->pendingClaim->id }}">
                    {!! Form::open(['url' => 'admin/sightings/claims/' . $sighting->pendingClaim->id . '/reject']) !!}
                    <div class="form-group">
                        {!! Form::label('staff_comments', 'Reason (sent to the player)') !!}
                        {!! Form::text('staff_comments', null, ['class' => 'form-control', 'maxlength' => 500, 'placeholder' => 'Optional']) !!}
                    </div>
                    <p class="small text-muted">The piece can't be used again. The mustang stays caught, so the player can link a different one.</p>
                    {!! Form::submit('Reject Claim', ['class' => 'btn btn-sm btn-danger']) !!}
                    {!! Form::close() !!}
                </div>
            @endif
        </div>
    @empty
        <p>No mustangs here.</p>
    @endforelse
    {!! $sightings->render() !!}
@endsection
