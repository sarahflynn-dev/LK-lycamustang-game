@extends('mustang.layout', ['isGeno' => true])

@section('profile-title')
    {{ $mustang->fullName }}
@endsection

@section('profile-content')
    {!! breadcrumbs(['Geno Masterlist' => 'genos', $mustang->fullName => $mustang->url]) !!}

    @include('mustang._header', ['mustang' => $mustang])

    {{-- Main Image --}}
    <div class="row mb-3">
        <div class="text-center col-md-7">
            <a href="{{ $mustang->image->imageUrl }}" data-lightbox="entry" data-title="{{ $mustang->fullName }}">
                <img src="{{ $mustang->image->imageUrl }}" class="image" alt="{{ $mustang->fullName }}" />
            </a>
        </div>
        @include('mustang._image_info', ['image' => $mustang->image, 'showStats' => true])
    </div>

    {{-- Info --}}
    <div class="card mustang-bio">
        <div class="card-header">
            <ul class="nav nav-tabs card-header-tabs">
                <li class="nav-item">
                    <a class="nav-link active" id="notesTab" data-toggle="tab" href="#notes" role="tab">Description</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="statsTab" data-toggle="tab" href="#stats" role="tab">Stats</a>
                </li>
                @if ($mustang->lineageRestriction < 2)
                    <li class="nav-item">
                        <a class="nav-link" id="lineageTab" data-toggle="tab" href="#lineage" role="tab">Lineage</a>
                    </li>
                @endif
                @if (Auth::check() && Auth::user()->hasPower('manage_mustangs'))
                    <li class="nav-item">
                        <a class="nav-link" id="settingsTab" data-toggle="tab" href="#settings-all" role="tab"><i class="fas fa-cog"></i></a>
                    </li>
                @endif
            </ul>
        </div>
        <div class="card-body tab-content">
            <div class="tab-pane fade show active" id="notes">
                @include('mustang._tab_notes', ['mustang' => $mustang])
            </div>
            <div class="tab-pane fade" id="stats">
                @include('mustang._tab_stats', ['mustang' => $mustang])
            </div>
            @if ($mustang->lineageRestriction < 2)
                <div class="tab-pane fade" id="lineage">
                    @include('mustang._tab_lineage')
                </div>
            @endif
            @if (Auth::check() && Auth::user()->hasPower('manage_mustangs'))
                <div class="tab-pane fade" id="settings-all">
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
                        <a href="#" class="btn btn-outline-danger btn-sm delete-mustang" data-id="{{ $mustang->id }}">Delete</a>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection

@section('scripts')
    @parent
    @include('mustang._image_js')
@endsection
