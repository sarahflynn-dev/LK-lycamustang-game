@extends('mustang.layout', ['isGeno' => true])

@section('profile-title')
    {{ $mustang->fullName }}
@endsection

@section('profile-content')
    {!! breadcrumbs(['Geno Masterlist' => 'genos', $mustang->fullName => $mustang->url]) !!}

    @include('mustang._header', ['mustang' => $mustang])

    {{-- Genos have no image: their info card sits where it would be --}}
    <div class="row mb-3">
        <div class="col-lg-7 col-md-9 d-flex">
            @include('mustang.geno._info_card', ['geno' => $mustang, 'withTabs' => true])
        </div>
    </div>

    {{-- The description is only shown to staff --}}
    @if (Auth::check() && Auth::user()->hasPower('manage_mustangs'))
        <div class="card mustang-bio">
            <div class="card-header">
                Description <span class="small text-muted">(only staff can see this)</span>
            </div>
            <div class="card-body">
                @include('mustang._tab_notes', ['mustang' => $mustang])
            </div>
        </div>
    @endif
@endsection

@section('scripts')
    @parent
    @include('mustang._image_js')
@endsection
