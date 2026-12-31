@extends('home.layout')

@section('home-title')
    {{ $sighting->name }}
@endsection

@section('home-content')
    @php $isCatcher = in_array($sighting->status, ['caught', 'claimed']) && $sighting->user_id == Auth::user()->id; @endphp
    {!! breadcrumbs(['Sightings' => 'sightings', e($sighting->name) => 'sightings/' . $sighting->id]) !!}
    <h1>{{ $sighting->name }} <span class="badge sighting-{{ $sighting->rarity }}">{{ $sighting->rarityName }}</span></h1>

    <div class="row">
        {{-- Only a sighting's own uploaded image shows; the Geno placeholder is left out --}}
        @if ($sighting->image_hash)
            <div class="col-md-5 mb-3">
                <img src="{{ $sighting->imageUrl }}" class="sighting-image" alt="{{ $sighting->name }}" />
            </div>
        @endif
        <div class="{{ $sighting->image_hash ? 'col-md-7' : 'col-xl-8 col-lg-10' }}">
            @if ($sighting->description)
                <p>{!! nl2br(e($sighting->description)) !!}</p>
            @endif

            @if ($attempt)
                @php $scenario = $attempt->scenario; @endphp
                <div class="card mb-3">
                    <div class="card-body">
                        <div class="text-muted">Choice {{ $attempt->rolls_passed + 1 }} of {{ count($attempt->scenarios) }}</div>
                        <h3>{{ $scenario['title'] }}</h3>
                        <p>{{ $scenario['text'] }}</p>
                        {!! Form::open(['url' => 'sightings/' . $sighting->id . '/choose', 'class' => 'sighting-choices']) !!}
                        <input type="hidden" name="step" value="{{ $attempt->rolls_passed }}" />
                        @foreach ($scenario['choices'] as $key => $choice)
                            <button type="submit" name="choice" value="{{ $key }}" class="btn btn-primary">{{ $choice }}</button>
                        @endforeach
                        {!! Form::close() !!}
                    </div>
                </div>
                {!! Form::open(['url' => 'sightings/' . $sighting->id . '/give-up', 'onsubmit' => "return confirm('Call off this chase? It counts as a failed attempt.')"]) !!}
                {!! Form::submit('Call off the chase', ['class' => 'btn btn-sm btn-outline-secondary']) !!}
                {!! Form::close() !!}
            @elseif ($sighting->status == 'active')
                <p>You need to get through {{ $sighting->rolls == 1 ? '1 choice' : $sighting->rolls . ' choices in a row' }} to catch this mustang. One wrong move ends the chase.</p>
                @if ($otherAttempt)
                    <div class="alert alert-warning">You're already chasing <a href="{{ $otherAttempt->sighting->url }}">{{ $otherAttempt->sighting->name }}</a>. Finish or call off that chase first.</div>
                @else
                    {!! Form::open(['url' => 'sightings/' . $sighting->id . '/start']) !!}
                    <button type="submit" class="btn btn-primary" id="startChase" {{ $cooldown ? 'disabled' : '' }}>Start the Chase</button>
                    {!! Form::close() !!}
                    @if ($cooldown)
                        <p class="mt-2" id="chaseCooldown" data-seconds="{{ now()->diffInSeconds($cooldown) + 1 }}">You can start another chase {{ $cooldown->diffForHumans() }}.</p>
                    @endif
                @endif
            @elseif ($sighting->status == 'pool')
                <p>This mustang is still in the pool, so only staff can see this page.</p>
            @elseif ($isCatcher)
                <div class="card">
                    <div class="card-body">
                        <h3>Congratulations!</h3>
                        <p>The mustang is now in your care. Here are the details on your new horse:</p>
                        @include('sightings._details')
                        @if ($sighting->status == 'caught')
                            @php
                                $pendingClaim = $claims->firstWhere('status', 'pending');
                                $lastRejected = $claims->firstWhere('status', 'rejected');
                            @endphp
                            <h4 class="mt-4">Claim Your Mustang</h4>
                            @if ($claimGallery && $sighting->claim_by)
                                <p class="{{ !$pendingClaim && $sighting->claim_by->lte(now()->addDays(2)) ? 'text-danger' : '' }}">
                                    @if ($pendingClaim)
                                        <i class="fas fa-pause fa-fw" aria-hidden="true"></i> The clock is stopped while staff review your art.
                                    @else
                                        <i class="fas fa-clock fa-fw" aria-hidden="true"></i> Link your art by <strong>{!! format_date($sighting->claim_by) !!}</strong> ({{ $sighting->claim_by->isPast() ? 'out of time' : $sighting->claim_by->diffForHumans(null, Carbon\CarbonInterface::DIFF_ABSOLUTE, false, 2) . ' left' }}), or this mustang returns to the wild.
                                    @endif
                                </p>
                            @endif
                            @if ($pendingClaim)
                                <p class="mb-0">Your claim art,
                                    @if ($pendingClaim->submission)
                                        <a href="{{ $pendingClaim->submission->url }}">{{ $pendingClaim->submission->title }}</a>,
                                    @endif
                                    is waiting for staff approval. Once it's approved, the mustang is added to your Genos.
                                </p>
                            @else
                                @if ($lastRejected)
                                    <div class="alert alert-warning">
                                        Your last claim art{{ $lastRejected->submission ? ', ' . $lastRejected->submission->title . ',' : '' }} wasn't accepted{{ $lastRejected->staff_comments ? ': ' . $lastRejected->staff_comments : '.' }}
                                        Link a different piece to try again.
                                    </div>
                                @endif
                                @if (!$claimGallery)
                                    <p class="mb-0">Staff haven't chosen a gallery for claim art yet, so you can't claim this mustang right now. Check back soon!</p>
                                @elseif ($claimChoices->isEmpty())
                                    <p class="mb-0">To claim this mustang, submit your claim art or literature to the <a href="{{ $claimGallery->url }}">{{ $claimGallery->name }}</a> gallery, then come back here to link it.
                                        Each piece can only be used for one claim.</p>
                                @else
                                    {!! Form::open(['url' => 'sightings/' . $sighting->id . '/claim']) !!}
                                    <p class="small text-muted mb-2">Choose the piece you submitted to the <a href="{{ $claimGallery->url }}">{{ $claimGallery->name }}</a> gallery for this mustang. Staff will review it.
                                        Each piece can only be used for one claim, ever, even if the claim isn't accepted.</p>
                                    <div class="facility-art-choices mb-3">
                                        @foreach ($claimChoices as $piece)
                                            <label class="facility-art-choice">
                                                <input type="radio" name="gallery_submission_id" value="{{ $piece->id }}" required />
                                                <span class="facility-art-card">
                                                    @if ($piece->hash)
                                                        <img src="{{ $piece->thumbnailUrl }}" alt="{{ $piece->title }}" />
                                                    @endif
                                                    <span class="facility-art-title">{{ $piece->title }}</span>
                                                    @if ($piece->status == 'Pending')
                                                        <span class="small text-muted d-block">Pending in gallery</span>
                                                    @endif
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                    {!! Form::submit('Submit Claim', ['class' => 'btn btn-primary']) !!}
                                    {!! Form::close() !!}
                                @endif
                            @endif
                        @elseif ($sighting->mustang)
                            <p class="mb-0 mt-3">Your claim is finalized. <a href="{{ $sighting->mustang->url }}">View your horse</a>.</p>
                        @endif
                    </div>
                </div>
            @else
                <p>{!! $sighting->user ? $sighting->user->displayName : 'Somebody' !!} caught this mustang{{ $wasLost ? ' while you were still chasing it' : '' }}.</p>
                <a href="{{ url('sightings') }}" class="btn btn-primary">See Other Sightings</a>
            @endif

            @if (!$isCatcher && $sighting->canViewDetails(Auth::user()))
                <div class="card mt-3">
                    <div class="card-body">
                        <h5>Staff View</h5>
                        <p class="text-muted">Players can't see these details until they catch the mustang.</p>
                        @include('sightings._details')
                        <a href="{{ url('admin/sightings/' . $sighting->status) }}" class="btn btn-sm btn-secondary mt-3">Manage</a>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection

@section('scripts')
    @parent
    @if ($cooldown)
        <script>
            $(document).ready(function() {
                var $text = $('#chaseCooldown');
                var end = Date.now() + $text.data('seconds') * 1000;
                var timer = setInterval(tick, 1000);
                tick();

                function tick() {
                    var left = Math.ceil((end - Date.now()) / 1000);
                    if (left > 0) {
                        $text.text('You can start another chase in ' + Math.floor(left / 60) + ':' + String(left % 60).padStart(2, '0') + '.');
                    } else {
                        clearInterval(timer);
                        $text.text('You\'ve caught your breath. Ready when you are.');
                        $('#startChase').prop('disabled', false);
                    }
                }
            });
        </script>
    @endif
@endsection
