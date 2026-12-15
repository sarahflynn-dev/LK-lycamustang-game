@extends('admin.story._layout')

@section('admin-title')
    {{ $effect->id ? 'Edit' : 'Add' }} Story Effect
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'Effects' => 'admin/story/effects', $effect->id ? e($effect->name) : 'Add Effect' => 'admin/story/effects']) !!}
    <h1>{{ $effect->id ? $effect->name : 'Add Effect' }}</h1>

    <div class="row">
        <div class="col-lg-5">
            {!! Form::model($effect, ['url' => 'admin/story/effects/' . ($effect->id ? 'edit/' . $effect->id : 'create'), 'files' => true, 'id' => 'effectForm']) !!}
            {!! Form::hidden('type', $effect->type) !!}
            <div class="form-group">
                {!! Form::label('name', 'Name') !!}
                {!! Form::text('name', null, ['class' => 'form-control', 'maxlength' => 50, 'required']) !!}
            </div>
            @if ($effect->type == 'image')
                @include('admin.story._file', [
                    'name' => 'image',
                    'label' => $effect->id ? 'Replace Image' : 'Image',
                    'required' => !$effect->id,
                    'help' => 'A see-through PNG or WebP, up to 10MB. It\'s stretched to cover the whole scene. For Scroll, use an image whose left and right edges match up.',
                ])
                <div class="form-group">
                    {!! Form::label('motion', 'Movement') !!}
                    {!! Form::select('motion', config('lorekeeper.story.motions'), null, ['class' => 'form-control']) !!}
                </div>
                {!! Form::hidden('amount') !!}
            @else
                <div class="form-group">
                    {!! Form::label('color', 'Color') !!}
                    {!! Form::input('color', 'color', null, ['class' => 'form-control']) !!}
                </div>
                <div class="form-group">
                    {!! Form::label('amount', 'Amount') !!}
                    {!! Form::input('range', 'amount', null, ['class' => 'custom-range', 'min' => 1, 'max' => 100]) !!}
                </div>
            @endif
            <div class="form-group">
                {!! Form::label('speed', 'Speed') !!}
                {!! Form::input('range', 'speed', null, ['class' => 'custom-range', 'min' => 1, 'max' => 100]) !!}
            </div>
            <div class="form-group">
                {!! Form::label('opacity', 'Strength') !!}
                {!! Form::input('range', 'opacity', null, ['class' => 'custom-range', 'min' => 5, 'max' => 100]) !!}
            </div>
            <div class="text-right mb-3">{!! Form::submit('Save', ['class' => 'btn btn-primary']) !!}</div>
            {!! Form::close() !!}
            @if ($effect->id)
                {!! Form::open(['url' => 'admin/story/library/effects/delete/' . $effect->id, 'data-confirm' => 'Delete this effect? This can\'t be undone.', 'class' => 'text-right mb-3']) !!}
                {!! Form::submit('Delete', ['class' => 'btn btn-danger']) !!}
                {!! Form::close() !!}
            @endif
        </div>
        <div class="col-lg-7">
            <h3>Preview</h3>
            <div class="story-player" id="effectPreview"></div>
        </div>
    </div>
@endsection

@section('scripts')
    @parent
    <script>
        $(function() {
            var effect = @json($effectData);
            var background = @json($background?->imageUrl);
            var player = new StoryPlayer(document.getElementById('effectPreview'), {
                still: true
            });

            function show() {
                ['motion', 'color', 'amount', 'speed', 'opacity'].forEach(function(field) {
                    var input = document.querySelector('#effectForm [name=' + field + ']');
                    if (input) effect[field] = input.type == 'range' || input.type == 'hidden' ? Number(input.value) : input.value;
                });
                player.showScene({
                    background: background,
                    sprites: [],
                    effects: effect.type != 'image' || effect.url ? [effect] : []
                });
            }
            $('#effectForm').on('input change', show);
            $('#effectForm [type=file]').on('change', function() {
                if (this.files[0]) effect.url = URL.createObjectURL(this.files[0]);
                show();
            });
            show();
        });
    </script>
@endsection
