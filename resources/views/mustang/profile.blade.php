@extends('mustang.layout', ['isGeno' => $mustang->is_geno])

@section('profile-title')
    {{ $mustang->fullName }}'s Profile
@endsection

@section('meta-img')
    {{ $mustang->image->thumbnailUrl }}
@endsection

@section('profile-content')
    @if ($mustang->is_geno)
        {!! breadcrumbs(['Geno Masterlist' => 'genos', $mustang->fullName => $mustang->url, 'Profile' => $mustang->url . '/profile']) !!}
    @else
        {!! breadcrumbs([
            $mustang->category->masterlist_sub_id ? $mustang->category->sublist->name . ' Masterlist' : 'Discovered Mustangs' => $mustang->category->masterlist_sub_id ? 'sublist/' . $mustang->category->sublist->key : 'masterlist',
            $mustang->fullName => $mustang->url,
            'Profile' => $mustang->url . '/profile',
        ]) !!}
    @endif

    @include('mustang._header', ['mustang' => $mustang])

    {{-- Genos have no art until their design is approved --}}
    @if (!$mustang->is_geno)
        <div class="mb-3">
            @include('mustang._art_tabs', ['mustang' => $mustang, 'imageClass' => 'img-fluid'])
        </div>
    @endif

    {{-- Bio --}}
    <a class="float-left" href="{{ url('reports/new?url=') . $mustang->url . '/profile' }}"><i class="fas fa-exclamation-triangle" data-toggle="tooltip" title="Click here to report this mustang's profile." style="opacity: 50%;"></i></a>
    @if (Auth::check() && ($mustang->user_id == Auth::user()->id || Auth::user()->hasPower('manage_mustangs')))
        <div class="text-right mb-2">
            <a href="{{ $mustang->url . '/profile/edit' }}" class="btn btn-outline-info btn-sm"><i class="fas fa-cog"></i> Edit Profile</a>
        </div>
    @endif
    @if ($mustang->profile->parsed_text)
        <div class="card mb-3">
            <div class="card-body parsed-text">
                {!! $mustang->profile->parsed_text !!}
            </div>
        </div>
    @endif

    @if (!$mustang->is_geno)
        @include('equipment._background', ['wearer' => $mustang])
        @include('equipment._worn', ['wearer' => $mustang])
    @endif

    @if ($mustang->is_trading || $mustang->is_gift_art_allowed || $mustang->is_gift_writing_allowed)
        <div class="card mb-3">
            <ul class="list-group list-group-flush">
                @if ($mustang->is_gift_art_allowed >= 1 && !$mustang->is_geno)
                    <li class="list-group-item">
                        <h5 class="mb-0"><i class="{{ $mustang->is_gift_art_allowed == 1 ? 'text-success' : 'text-secondary' }} far fa-circle fa-fw mr-2"></i>
                            {{ $mustang->is_gift_art_allowed == 1 ? 'Gift art is allowed' : 'Please ask before gift art' }}</h5>
                    </li>
                @endif
                @if ($mustang->is_gift_writing_allowed >= 1 && !$mustang->is_geno)
                    <li class="list-group-item">
                        <h5 class="mb-0"><i class="{{ $mustang->is_gift_writing_allowed == 1 ? 'text-success' : 'text-secondary' }} far fa-circle fa-fw mr-2"></i>
                            {{ $mustang->is_gift_writing_allowed == 1 ? 'Gift writing is allowed' : 'Please ask before gift writing' }}</h5>
                    </li>
                @endif
                @if ($mustang->is_trading)
                    <li class="list-group-item">
                        <h5 class="mb-0"><i class="text-success far fa-circle fa-fw mr-2"></i> Open for trades</h5>
                    </li>
                @endif
            </ul>
        </div>
    @endif
@endsection
