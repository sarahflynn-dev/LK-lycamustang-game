@extends('mustang.layout', ['isGeno' => $mustang->is_geno])

@section('profile-title')
    {{ $mustang->fullName }}
@endsection

@section('meta-img')
    {{ $mustang->image->thumbnailUrl }}
@endsection

@section('profile-content')
    @if ($mustang->is_geno)
        {!! breadcrumbs(['Geno Masterlist' => 'genos', $mustang->fullName => $mustang->url]) !!}
    @else
        {!! breadcrumbs([
            $mustang->category->masterlist_sub_id ? $mustang->category->sublist->name . ' Masterlist' : 'Discovered Mustangs' => $mustang->category->masterlist_sub_id ? 'sublist/' . $mustang->category->sublist->key : 'masterlist',
            $mustang->fullName => $mustang->url,
        ]) !!}
    @endif

    @include('mustang._header', ['mustang' => $mustang])

    {{-- Main Image --}}
    <div class="row mb-3">
        <div class="col-md-7">
            @include('mustang._art_tabs', ['mustang' => $mustang])
        </div>
        @include('mustang._image_info', ['image' => $mustang->image])
    </div>

    {{-- Info --}}
    <div class="card mustang-bio mb-3">
        <div class="card-header">
            <ul class="nav nav-tabs card-header-tabs">
                <li class="nav-item">
                    <a class="nav-link active" id="statsTab" data-toggle="tab" href="#stats" role="tab">Stats</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="notesTab" data-toggle="tab" href="#notes" role="tab">Description</a>
                </li>
                @if ($mustang->lineageRestriction < 2)
                    <li class="nav-item">
                        <a class="nav-link" id="lineageTab" data-toggle="tab" href="#lineage" role="tab">Lineage</a>
                    </li>
                @endif
                @if (Auth::check() && Auth::user()->hasPower('manage_mustangs'))
                    <li class="nav-item">
                        <a class="nav-link" id="settingsTab" data-toggle="tab" href="#settings-{{ $mustang->slug }}" role="tab"><i class="fas fa-cog"></i></a>
                    </li>
                @endif
            </ul>
        </div>
        <div class="card-body tab-content">
            <div class="tab-pane fade show active" id="stats">
                @include('mustang._tab_stats', ['mustang' => $mustang])
            </div>
            <div class="tab-pane fade" id="notes">
                @include('mustang._tab_notes', ['mustang' => $mustang])
            </div>
            @if ($mustang->lineageRestriction < 2)
                <div class="tab-pane fade" id="lineage">
                    @include('mustang._tab_lineage')
                </div>
            @endif
            @if (Auth::check() && Auth::user()->hasPower('manage_mustangs'))
                <div class="tab-pane fade" id="settings-{{ $mustang->slug }}">
                    {!! Form::open(['url' => $mustang->is_geno ? 'admin/geno/' . $mustang->id . '/settings' : 'admin/mustang/' . $mustang->slug . '/settings']) !!}
                    <div class="form-group">
                        {!! Form::checkbox('is_visible', 1, $mustang->is_visible, ['class' => 'form-check-input', 'data-toggle' => 'toggle']) !!}
                        {!! Form::label('is_visible', 'Is Visible', ['class' => 'form-check-label ml-3']) !!} {!! add_help('Turn this off to hide the mustang. Only mods with the Manage Masterlist power (that\'s you!) can view it - the owner will also not be able to see the mustang\'s page.') !!}
                    </div>
                    <div class="text-right">
                        {!! Form::submit('Edit', ['class' => 'btn btn-primary']) !!}
                    </div>
                    {!! Form::close() !!}
                    <hr />
                    <div class="text-right">
                        <a href="#" class="btn btn-outline-danger btn-sm delete-mustang" data-slug="{{ $mustang->slug }}">Delete Mustang</a>
                    </div>
                </div>
            @endif
        </div>
    </div>

    @if (!$mustang->is_geno)
        @include('equipment._background', ['wearer' => $mustang])
        @include('equipment._worn', ['wearer' => $mustang])
    @endif
@endsection

@section('scripts')
    @parent
    @include('mustang._image_js', ['mustang' => $mustang])
@endsection
