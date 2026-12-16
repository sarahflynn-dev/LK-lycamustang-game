{!! Form::open(['url' => 'admin/mustang/image/' . $image->id . '/reupload', 'files' => true]) !!}
<div class="form-group">
    {!! Form::label('Mustang Image') !!} {!! add_help('This is the full masterlist image. Note that the image is not protected in any way, so take precautions to avoid art/design theft.') !!}
    <div class="custom-file">
        {!! Form::label('image', 'Choose file...', ['class' => 'custom-file-label']) !!}
        {!! Form::file('image', ['class' => 'custom-file-input', 'id' => 'mainImage']) !!}
    </div>
    <div class="small text-muted mt-1">
        @if ($image->mustang && $image->mustang->is_geno)
            Geno image: any size.
        @elseif ($image->mustang && $image->mustang->registration_image_id == $image->id)
            Registration artwork: any size, up to 20MB.
        @else
            Must be exactly {{ App\Models\Mustang\MustangImage::ART_WIDTH }} x {{ App\Models\Mustang\MustangImage::ART_HEIGHT }} pixels, up to 20MB.
        @endif
    </div>
</div>

<div class="text-right">
    {!! Form::submit('Edit', ['class' => 'btn btn-primary']) !!}
</div>
{!! Form::close() !!}

<script>
    $(document).ready(function() {
        //$('#useCropper').bootstrapToggle();
        bsCustomFileInput.init();

    });
</script>
