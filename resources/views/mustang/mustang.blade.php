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
        @include('mustang._image_info', ['image' => $mustang->image, 'showStats' => true])
    </div>

    {{-- Info --}}
    <div class="card mustang-bio mb-3">
        <div class="card-header">
            <ul class="nav nav-tabs card-header-tabs icon-tabs">
                <li class="nav-item">
                    <a class="nav-link active" id="notesTab" data-toggle="tab" href="#notes" role="tab" title="Description"><i class="hgi hgi-stroke hgi-rounded hgi-newspaper" aria-hidden="true"></i><span class="tab-label">Description</span></a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="statsTab" data-toggle="tab" href="#stats" role="tab" title="Stats"><i class="hgi hgi-stroke hgi-rounded hgi-chart" aria-hidden="true"></i><span class="tab-label">Stats</span></a>
                </li>
                @if ($mustang->lineageRestriction < 2)
                    <li class="nav-item">
                        <a class="nav-link" id="lineageTab" data-toggle="tab" href="#lineage" role="tab" title="Lineage"><i class="hgi hgi-stroke hgi-rounded hgi-horse" aria-hidden="true"></i><span class="tab-label">Lineage</span></a>
                    </li>
                @endif
                @if ($mustang->lineageRestriction < 1)
                    <li class="nav-item">
                        <a class="nav-link" id="childrenTab" data-toggle="tab" href="#children" role="tab" title="Children"><i class="hgi hgi-stroke hgi-rounded hgi-baby-bed-02" aria-hidden="true"></i><span class="tab-label">Children</span></a>
                    </li>
                @endif
                @if (!$mustang->is_geno)
                    <li class="nav-item">
                        <a class="nav-link" id="backgroundTab" data-toggle="tab" href="#background" role="tab" title="Background"><i class="hgi hgi-stroke hgi-rounded hgi-image-03" aria-hidden="true"></i><span class="tab-label">Background</span></a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="tackTab" data-toggle="tab" href="#tack" role="tab" title="Tack &amp; Equipment"><x-hugeicon name="saddle" /><span class="tab-label">Tack &amp; Equipment</span></a>
                    </li>
                @endif
                @if (Auth::check() && Auth::user()->hasPower('manage_mustangs'))
                    <li class="nav-item">
                        <a class="nav-link" id="settingsTab" data-toggle="tab" href="#settings-{{ $mustang->slug }}" role="tab" title="Settings" aria-label="Settings"><i class="fas fa-cog"></i></a>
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
            @if ($mustang->lineageRestriction < 1)
                <div class="tab-pane fade" id="children">
                    @include('mustang._tab_children', ['mustang' => $mustang])
                </div>
            @endif
            @if (!$mustang->is_geno)
                {{-- The background behind the art, which the owner applies from their inventory --}}
                <div class="tab-pane fade" id="background">
                    @php
                        $wearer = $mustang;
                        $applied = $mustang
                            ->background()
                            ->with('stack.item')
                            ->first();
                        $isOwner = Auth::check() && Auth::user()->id == $mustang->user_id;
                        $canManage = $isOwner || (Auth::check() && Auth::user()->hasPower('manage_mustangs'));
                    @endphp
                    @include('equipment._background_body')
                </div>
                {{-- What the mustang is wearing --}}
                <div class="tab-pane fade" id="tack">
                    @include('equipment._worn', ['wearer' => $mustang, 'inTab' => true])
                </div>
            @endif
            @if (Auth::check() && Auth::user()->hasPower('manage_mustangs'))
                <div class="tab-pane fade" id="settings-{{ $mustang->slug }}">
                    <p>
                        <a href="{{ $mustang->is_geno ? url('admin/geno/' . $mustang->id . '/edit') : url('admin/mustang/' . $mustang->slug . '/edit') }}" class="btn btn-outline-info btn-sm"><i class="fas fa-pen"></i> Edit
                            {{ $mustang->is_geno ? 'Geno' : 'Mustang' }}</a>
                        <span class="small text-muted ml-1">Everything on one page, like Create Mustang.</span>
                    </p>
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
@endsection

@section('scripts')
    @parent
    @include('mustang._image_js', ['mustang' => $mustang])
@endsection
