@extends('home.layout')

@section('home-title')
    {{ $character->id ? 'Edit' : 'Create' }} Character
@endsection

@section('home-content')
    {!! breadcrumbs(['My Characters' => 'characters', ($character->id ? 'Edit' : 'Create') . ' Character' => $character->id ? 'characters/edit/' . $character->id : 'characters/create']) !!}

    <h1>{{ $character->id ? 'Edit' : 'Create' }} Character</h1>

    <p>Characters must be human and original, and follow the <a href="{{ url('info/character-rules') }}">Character Rules</a>.</p>

    {!! Form::model($character, ['url' => $character->id ? 'characters/edit/' . $character->id : 'characters/create', 'files' => true]) !!}
    <div class="row">
        <div class="col-md-6 form-group">
            {!! Form::label('name', 'Name') !!}
            {!! Form::text('name', null, ['class' => 'form-control', 'maxlength' => 100, 'required']) !!}
        </div>
        <div class="col-md-6 form-group">
            {!! Form::label('age', 'Age (Optional)') !!}
            {!! Form::text('age', null, ['class' => 'form-control', 'maxlength' => 50]) !!}
        </div>
        <div class="col-md-6 form-group">
            {!! Form::label('height', 'Height (Optional)') !!} {!! add_help('Use any units you like, such as 5\'6" or 168 cm.') !!}
            {!! Form::text('height', null, ['class' => 'form-control', 'maxlength' => 50]) !!}
        </div>
        <div class="col-md-6 form-group">
            {!! Form::label('misc', 'Misc (Optional)') !!} {!! add_help('Obscure information, such as otherworldly ties, military status, or other identity information.') !!}
            {!! Form::text('misc', null, ['class' => 'form-control', 'maxlength' => 100]) !!}
        </div>
        @if ($character->id && Auth::user()->hasPower('manage_mustangs'))
            <div class="col-md-6 form-group">
                {!! Form::label('character_category_id', 'Category') !!} {!! add_help('Only staff can change this. Players earn categories by completing missions.') !!}
                {!! Form::select('character_category_id', $categories, null, ['class' => 'form-control']) !!}
            </div>
        @else
            <div class="col-md-6 form-group">
                <div class="mb-2">Category</div>
                <div>{!! $character->category ? $character->category->displayName : 'None' !!}</div>
                <div class="small text-muted">Earned by completing missions.</div>
            </div>
        @endif
    </div>
    <div class="row">
        <div class="col-md-6 form-group">
            {!! Form::label('image', $character->image_hash ? 'New Picture (Optional)' : 'Picture') !!} {!! add_help('PNG, JPG, GIF or WebP, up to 4MB. Use a PNG or WebP with a transparent background if you want a scene to show behind your Character. It must be your own, or used with the artist\'s permission.') !!}
            <div class="custom-file">
                {!! Form::label('image', 'Choose file...', ['class' => 'custom-file-label']) !!}
                {!! Form::file('image', ['class' => 'custom-file-input', 'accept' => 'image/png,image/jpeg,image/gif,image/webp'] + ($character->image_hash || $creatorResult ? [] : ['required'])) !!}
            </div>
            @if ($creatorResults->count())
                <div class="mt-2">
                    {!! Form::label('creator_result_id', 'Or use a picture from the Character Creator', ['class' => 'small mb-1']) !!}
                    {!! Form::select('creator_result_id', ['' => 'None'] + $creatorResults->mapWithKeys(fn ($r) => [$r->id => $r->label])->all(), old('creator_result_id', $creatorResult?->id), ['class' => 'form-control form-control-sm', 'id' => 'creator_result_id']) !!}
                    <div class="creator-result-preview mt-2 {{ old('creator_result_id', $creatorResult?->id) ? '' : 'hide' }}">
                        @foreach ($creatorResults as $result)
                            <img src="{{ $result->imageUrl }}" data-id="{{ $result->id }}" data-credit="{{ $result->creator?->artist_credit }}" class="creator-result-thumb {{ old('creator_result_id', $creatorResult?->id) == $result->id ? '' : 'hide' }}" alt="Character Creator picture">
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
        <div class="col-md-6 form-group">
            {!! Form::label('artist', 'Artist') !!} {!! add_help('Who made the picture. If you did, enter your own name.') !!}
            {!! Form::text('artist', $character->id ? null : old('artist', $creatorResult?->creator?->artist_credit), ['class' => 'form-control', 'maxlength' => 100, 'required']) !!}
        </div>
    </div>
    <div class="form-group">
        {!! Form::label('description', 'Short Bio') !!}
        {!! Form::textarea('description', null, ['class' => 'form-control wysiwyg']) !!}
    </div>
    @if (!$character->id || $character->user_id == Auth::user()->id)
        <div class="form-group">
            {!! Form::checkbox('is_public', 1, $character->id ? null : true, ['class' => 'form-check-input', 'data-toggle' => 'toggle', 'id' => 'is_public']) !!}
            {!! Form::label('is_public', 'Show Publicly', ['class' => 'form-check-label ml-3']) !!} {!! add_help('Turn this off to hide the character from the Handlers list and your profile. Only you and staff will be able to see it.') !!}
        </div>
    @endif
    @if ($character->id && Auth::user()->hasPower('manage_mustangs'))
        <div class="form-group">
            {!! Form::checkbox('is_visible', 1, null, ['class' => 'form-check-input', 'data-toggle' => 'toggle']) !!}
            {!! Form::label('is_visible', 'Allowed by Staff', ['class' => 'form-check-label ml-3']) !!} {!! add_help('Only staff see this. Turn it off to hide the character from everyone except its owner and staff. The owner can\'t turn it back on.') !!}
        </div>
    @endif
    <div class="text-right">
        {!! Form::submit($character->id ? 'Save' : 'Create', ['class' => 'btn btn-primary']) !!}
    </div>
    {!! Form::close() !!}

    @if ($character->id)
        <div class="mt-4">
            @include('worldexpansion._home_form', ['model' => $character, 'url' => 'characters/' . $character->id . '/world', 'asStaff' => Auth::user()->hasPower('manage_mustangs')])
        </div>
        <hr />
        {!! Form::open([
            'url' => 'characters/delete/' . $character->id,
            'class' => 'text-right',
            'onsubmit' => "return confirm('Delete this character? This can\\'t be undone. Anything it\\'s wearing goes back to the inventory, but bought apparel slots are lost.')",
        ]) !!}
        {!! Form::submit('Delete Character', ['class' => 'btn btn-outline-danger btn-sm']) !!}
        {!! Form::close() !!}
    @endif
@endsection

@section('scripts')
    @parent
    <script>
        // Character Creator extension: choosing a saved picture stands in for an upload
        $('#creator_result_id').on('change', function() {
            var id = $(this).val();
            $('.creator-result-thumb').addClass('hide').filter('[data-id="' + id + '"]').removeClass('hide');
            $('.creator-result-preview').toggleClass('hide', !id);
            @if (!$character->image_hash)
                $('input[name=image]').prop('required', !id);
            @endif
            var credit = $('.creator-result-thumb[data-id="' + id + '"]').data('credit');
            if (id && credit && !$('input[name=artist]').val()) {
                $('input[name=artist]').val(credit);
            }
        });
    </script>
@endsection
