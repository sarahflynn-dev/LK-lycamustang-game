<div class="row">
    @foreach ($mustang->images as $image)
        <div class="col-md-3 col-4">
            <a href="#" class="d-block"><img src="{{ $image->thumbnailUrl }}" class="image-thumb img-thumbnail mustang-thumb" alt="Thumbnail for {{ $image->mustang->fullName }}" /></a>
        </div>
    @endforeach
</div>
