@extends('layouts.app')

@section('title')
    Handlers :: {{ $character->name }}
@endsection

@section('sidebar')
    @include('browse._sidebar')
@endsection

@section('content')
    {!! breadcrumbs(['Handlers' => 'handlers', $character->name => $character->url]) !!}
    <h1 class="mb-0">
        @include('widgets._likes', ['likeable' => $character, 'likeUrl' => 'characters/' . $character->id . '/like'])
        @if ($character->canEdit(Auth::user()))
            <a href="{{ url('characters/edit/' . $character->id) }}" class="btn btn-outline-info btn-sm float-right ml-2"><i class="fas fa-cog"></i> Edit Character</a>
        @endif
        @if ($character->hiddenReason)
            <i class="fas fa-eye-slash" data-toggle="tooltip" title="{{ $character->hiddenReason }}"></i>
        @endif
        {{ $character->name }}
    </h1>
    <div class="mb-3">
        Owned by {!! $character->user->displayName !!}
    </div>

    <div class="row">
        <div class="col-md-5 mb-3">
            <div class="character-portrait character-portrait-large">@include('characters._portrait')</div>
            @if ($character->image_hash && $character->artist)
                <div class="small mt-2">Art by {{ $character->artist }}</div>
            @endif
        </div>
        <div class="col-md-7">
            <div class="card mb-3">
                <div class="card-header">
                    <h2 class="h4 mb-0 character-name">{{ $character->name }}</h2>
                </div>
                <div class="card-body">
                    <dl class="row mb-0 character-details">
                        <dt class="col-4 col-lg-3">Level</dt>
                        <dd class="col-8 col-lg-9">@include('widgets._xp_progress')</dd>
                        @foreach (['Age' => $character->age, 'Height' => $character->height, 'Misc' => $character->misc] as $label => $value)
                            <dt class="col-4 col-lg-3">{{ $label }}</dt>
                            <dd class="col-8 col-lg-9">
                                @if (filled($value))
                                    {{ $value }}
                                @else
                                    <span class="text-muted">Not set yet</span>
                                    @if ($character->canEdit(Auth::user()))
                                        <a href="{{ url('characters/edit/' . $character->id) }}" class="ml-1" aria-label="Add {{ $label }}">Add</a>
                                    @endif
                                @endif
                            </dd>
                        @endforeach
                        <dt class="col-4 col-lg-3">Category</dt>
                        <dd class="col-8 col-lg-9">{!! $character->category ? $character->category->displayName : 'None' !!}</dd>
                        {{-- World Expansion: home and faction --}}
                        @if ($character->location)
                            <dt class="col-4 col-lg-3">Home</dt>
                            <dd class="col-8 col-lg-9">{!! $character->location !!}</dd>
                        @endif
                        @if ($character->currentFaction)
                            <dt class="col-4 col-lg-3">Faction</dt>
                            <dd class="col-8 col-lg-9">{!! $character->currentFaction !!}{!! $character->factionRank ? ' (' . $character->factionRank->displayName . ')' : '' !!}</dd>
                        @endif
                    </dl>
                </div>
            </div>
            <div class="card mustang-bio mb-3">
                <div class="card-header">
                    <ul class="nav nav-tabs card-header-tabs" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" id="bioTab" data-toggle="tab" href="#bio" role="tab" aria-controls="bio" aria-selected="true">Short Bio</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="apparelTab" data-toggle="tab" href="#apparel" role="tab" aria-controls="apparel" aria-selected="false">Tack &amp; Apparel</a>
                        </li>
                    </ul>
                </div>
                <div class="card-body tab-content">
                    <div class="tab-pane fade show active parsed-text" id="bio" role="tabpanel" aria-labelledby="bioTab">
                        {!! $character->parsed_description ?: '<p class="text-muted mb-0">No bio yet.</p>' !!}
                    </div>
                    <div class="tab-pane fade" id="apparel" role="tabpanel" aria-labelledby="apparelTab">
                        @include('equipment._worn', ['wearer' => $character, 'inTab' => true])
                    </div>
                </div>
            </div>
            @include('equipment._background', ['wearer' => $character])
        </div>
    </div>
@endsection

@section('scripts')
    @parent
    <script>
        $(document).ready(function() {
            // Equipping, removing and buying reload the page, so this comes back to the same tab
            $('#apparel form').each(function() {
                this.action += '#tack-apparel';
            });
            if (window.location.hash === '#tack-apparel') {
                $('#apparelTab').tab('show');
            }
        });
    </script>
@endsection
