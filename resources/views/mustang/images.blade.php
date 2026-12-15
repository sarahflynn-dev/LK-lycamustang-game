@extends('mustang.layout', ['isGeno' => $mustang->is_geno])

@section('profile-title')
    {{ $mustang->fullName }}'s Images
@endsection

@section('meta-img')
    {{ $mustang->image->thumbnailUrl }}
@endsection

@section('profile-content')
    {!! breadcrumbs([
        $mustang->category->masterlist_sub_id ? $mustang->category->sublist->name . ' Masterlist' : 'Discovered Mustangs' => $mustang->category->masterlist_sub_id ? 'sublist/' . $mustang->category->sublist->key : 'masterlist',
        $mustang->fullName => $mustang->url,
        'Images' => $mustang->url . '/images',
    ]) !!}

    @include('mustang._header', ['mustang' => $mustang])

    <div class="tab-content">
        @foreach ($mustang->images($user)->with('features.feature')->with('species')->with('rarity')->get() as $image)
            <div class="tab-pane fade {{ $image->id == $mustang->mustang_image_id ? 'show active' : '' }}" id="image-{{ $image->id }}">
                <div class="row mb-3">
                    <div class="col-md-7">
                        <div class="text-center">
                            <a href="{{ $image->canViewFull(Auth::check() ? Auth::user() : null) && file_exists(public_path($image->imageDirectory . '/' . $image->fullsizeFileName)) ? $image->fullsizeUrl : $image->imageUrl }}" data-lightbox="entry"
                                data-title="{{ $mustang->fullName }} [#{{ $image->id }}] {{ $image->canViewFull(Auth::check() ? Auth::user() : null) && file_exists(public_path($image->imageDirectory . '/' . $image->fullsizeFileName)) ? ' : Full-size Image' : '' }}">
                                <img src="{{ $image->canViewFull(Auth::check() ? Auth::user() : null) && file_exists(public_path($image->imageDirectory . '/' . $image->fullsizeFileName)) ? $image->fullsizeUrl : $image->imageUrl }}" class="image"
                                    {!! $image->backdrop !!} alt="{{ $image->mustang->fullName }}" />
                            </a>
                        </div>
                        @if ($image->canViewFull(Auth::check() ? Auth::user() : null) && file_exists(public_path($image->imageDirectory . '/' . $image->fullsizeFileName)))
                            <div class="text-right">You are viewing the full-size image. <a href="{{ $image->imageUrl }}">View watermarked image</a>?</div>
                        @endif
                    </div>
                    @include('mustang._image_info', ['image' => $image])
                </div>
            </div>
        @endforeach
    </div>
    <?php $canManage = Auth::check() && Auth::user()->hasPower('manage_mustangs'); ?>
    <h3>
        Images
        @if ($canManage)
            <a href="{{ url('admin/mustang/' . $mustang->slug . '/image') }}" class="float-right btn btn-outline-info btn-sm"><i class="fas fa-plus"></i> Add Image</a>
        @endif
    </h3>

    <ul class="row nav image-nav mb-2" @if ($canManage) id="sortable" @endif>
        @foreach ($mustang->images($user)->get() as $image)
            <li class="col-md-3 col-6 text-center nav-item sort-item" data-id="{{ $image->id }}">
                <a id="thumbnail-{{ $image->id }}" data-toggle="tab" href="#image-{{ $image->id }}" role="tab" class="{{ $image->id == $mustang->mustang_image_id ? 'active' : '' }}"><img src="{{ $image->thumbnailUrl }}"
                        class="img-thumbnail mustang-thumb" {!! $image->backdrop !!} alt="Thumbnail for {{ $image->mustang->fullName }}" /></a>
                @if ($canManage)
                    {{-- Staff can swap the art on any image at any time; no design update needed --}}
                    <a href="#" class="btn btn-outline-info btn-sm reupload-image thumb-reupload" data-id="{{ $image->id }}"><i class="fas fa-upload"></i> Re-upload</a>
                @endif
            </li>
        @endforeach
    </ul>
    @if ($canManage)
        {!! Form::open(['url' => 'admin/mustang/' . $mustang->slug . '/images/sort', 'class' => 'text-right']) !!}
        {!! Form::hidden('sort', '', ['id' => 'sortableOrder']) !!}
        {!! Form::submit('Save Order', ['class' => 'btn btn-primary']) !!}
        {!! Form::close() !!}
    @endif
@endsection
@section('scripts')
    @parent
    @include('mustang._image_js')
    @if ($canManage)
        <script>
            $(document).ready(function() {
                $("#sortable").sortable({
                    mustangs: '.sort-item',
                    placeholder: "sortable-placeholder",
                    stop: function(event, ui) {
                        $('#sortableOrder').val($(this).sortable("toArray", {
                            attribute: "data-id"
                        }));
                    },
                    create: function() {
                        $('#sortableOrder').val($(this).sortable("toArray", {
                            attribute: "data-id"
                        }));
                    }
                });
                $("#sortable").disableSelection();
            });
        </script>
    @endif
@endsection
