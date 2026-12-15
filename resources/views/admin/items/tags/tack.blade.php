@include('equipment._tag_settings')

{{-- Tack artwork, drawn over a mustang's base artwork when equipped --}}
@php $tackImage = $tag->data['image'] ?? null; @endphp
<h3>Tack Artwork</h3>
<p>Drawn over a mustang's base artwork while it's equipped, in the order the owner sorts their tack. It isn't shown on registration art, linked art or thumbnails. The item's own image is still what players see in shops and inventories.</p>
@if ($tackImage)
    <div class="mb-3"><img src="{{ asset($tackImage) }}" class="mw-100 rounded" style="max-height: 300px; background: repeating-conic-gradient(#ddd 0 25%, #fff 0 50%) 0 0 / 20px 20px;" alt="Current tack artwork" /></div>
    <div class="custom-control custom-checkbox mb-3">
        {!! Form::checkbox('remove_tack_image', 1, false, ['class' => 'custom-control-input', 'id' => 'removeTackImage']) !!}
        {!! Form::label('removeTackImage', 'Remove this artwork', ['class' => 'custom-control-label']) !!}
    </div>
@endif
<div class="form-group">
    {!! Form::label('tack_image', $tackImage ? 'New Artwork (Optional)' : 'Artwork (Optional)') !!}
    <div class="custom-file">
        {!! Form::label('tack_image', 'Choose file...', ['class' => 'custom-file-label']) !!}
        {!! Form::file('tack_image', ['class' => 'custom-file-input', 'accept' => 'image/png,image/webp']) !!}
    </div>
    <div class="text-muted">A transparent PNG or WebP, up to 20MB. Must be exactly {{ App\Models\Mustang\MustangImage::ART_WIDTH }} x {{ App\Models\Mustang\MustangImage::ART_HEIGHT }} pixels, the same as the mustang artwork it sits on.</div>
</div>
