{{-- A file field. Needs $name and $label, and can take $accept, $help and $required --}}
@php
    $fileId = $name . '-' . Str::random(5);
@endphp
<div class="form-group">
    {!! Form::label($fileId, $label) !!}
    @isset($help)
        {!! add_help($help) !!}
    @endisset
    <div class="custom-file">
        {!! Form::file($name, ['id' => $fileId, 'class' => 'custom-file-input', 'accept' => $accept ?? 'image/png,image/jpeg,image/webp'] + (!empty($required) ? ['required'] : [])) !!}
        <label class="custom-file-label" for="{{ $fileId }}">Choose file...</label>
    </div>
</div>
