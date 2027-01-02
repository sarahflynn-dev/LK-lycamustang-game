@extends('mustang.layout', ['isGeno' => true])

@section('profile-title')
    {{ $mustang->fullName }}
@endsection

@section('profile-content')
    {!! breadcrumbs(['Geno Masterlist' => 'genos', $mustang->fullName => $mustang->url]) !!}

    @include('mustang._header', ['mustang' => $mustang])

    {{-- Genos have no image: their info card sits where it would be --}}
    <div class="row mb-3">
        <div class="col-12 d-flex" style="max-width: 456px;">
            @include('mustang.geno._info_card', ['geno' => $mustang, 'withTabs' => true])
        </div>
    </div>
@endsection

@section('scripts')
    @parent
    @include('mustang._image_js')
@endsection
