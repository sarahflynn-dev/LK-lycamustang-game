@php
    $image = $tag->getData()['image'];
    $fits = config('lorekeeper.equipment.backgrounds.' . $tag->tag);
@endphp
<h3>Background Artwork</h3>

<p>This is shown behind a {{ $fits == 'mustang' ? 'mustang' : 'Character' }}'s art when its owner applies the item. The item's own image is still what players see in shops and inventories.</p>

@if ($image)
    <div class="mb-3"><img src="{{ asset($image) }}" class="mw-100 rounded" style="max-height: 300px;" alt="Current background artwork" /></div>
@endif
<div class="form-group">
    {!! Form::label('background_image', $image ? 'New Artwork (Optional)' : 'Artwork') !!}
    <div class="custom-file">
        {!! Form::label('background_image', 'Choose file...', ['class' => 'custom-file-label']) !!}
        {!! Form::file('background_image', ['class' => 'custom-file-input', 'accept' => 'image/png,image/jpeg,image/webp'] + ($image ? [] : ['required'])) !!}
    </div>
    <div class="text-muted">PNG, JPG or WebP, up to 8MB. {{ $fits == 'mustang' ? 'Landscape works best, such as 2400px x 1500px.' : 'Portrait works best, such as 1500px x 2000px.' }} Keep the ground along the bottom edge, as the top and sides are
        cropped to fit.</div>
</div>
