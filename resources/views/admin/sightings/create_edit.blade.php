@extends('admin.layout')

@section('admin-title')
    {{ $sighting->id ? 'Edit' : 'Add' }} Sighting
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'Sightings' => 'admin/sightings', ($sighting->id ? 'Edit' : 'Add') . ' Sighting' => 'admin/sightings/' . ($sighting->id ? 'edit/' . $sighting->id : 'create')]) !!}
    <h1>{{ $sighting->id ? 'Edit' : 'Add' }} Sighting</h1>

    {!! Form::model($sighting, ['url' => 'admin/sightings/' . ($sighting->id ? 'edit/' . $sighting->id : 'create'), 'files' => true]) !!}

    <h3>What Players See</h3>
    <div class="row">
        <div class="col-md-6 form-group">
            {!! Form::label('name', 'Name') !!} {!! add_help('Something that describes the horse at a glance, such as Dusty Bay Mare.') !!}
            {!! Form::text('name', null, ['class' => 'form-control', 'maxlength' => 100, 'required']) !!}
        </div>
        <div class="col-md-6 form-group">
            {!! Form::label('rarity_id', 'Rarity') !!} {!! add_help('Decides how many choices in a row a player has to get through. Each rarity\'s number is set on its own page, under Rarities.') !!}
            {!! Form::select('rarity_id', $rarities, null, ['class' => 'form-control']) !!}
        </div>
    </div>
    <div class="form-group">
        {!! Form::label('description', 'Description (Optional)') !!}
        {!! Form::textarea('description', null, ['class' => 'form-control', 'rows' => 3, 'maxlength' => 5000]) !!}
    </div>
    <div class="form-group">
        {!! Form::label('image', 'Image (Optional)') !!} {!! add_help('PNG, JPG, GIF or WebP, up to 2MB. A placeholder is used if you leave this empty.') !!}
        @if ($sighting->image_hash)
            <div class="mb-2"><img src="{{ $sighting->imageUrl }}" class="sighting-thumb" alt="Current image" /></div>
        @endif
        <div class="custom-file">
            {!! Form::label('image', 'Choose file...', ['class' => 'custom-file-label']) !!}
            {!! Form::file('image', ['class' => 'custom-file-input', 'accept' => 'image/png,image/jpeg,image/gif,image/webp']) !!}
        </div>
        @if ($sighting->image_hash)
            <div class="custom-control custom-checkbox mt-2">
                {!! Form::checkbox('remove_image', 1, false, ['class' => 'custom-control-input', 'id' => 'remove_image']) !!}
                {!! Form::label('remove_image', 'Remove current image', ['class' => 'custom-control-label']) !!}
            </div>
        @endif
    </div>

    <h3>Revealed When Caught</h3>
    <div class="row">
        <div class="col-md-4 form-group">
            {!! Form::label('temperament', 'Temperament') !!}
            {!! Form::select('temperament', $temperaments, null, ['class' => 'form-control']) !!}
        </div>
        <div class="col-md-4 form-group">
            {!! Form::label('breed', 'Breed') !!}
            {!! Form::text('breed', null, ['class' => 'form-control', 'maxlength' => 100, 'required']) !!}
        </div>
        <div class="col-md-4 form-group">
            {!! Form::label('sex', 'Sex') !!}
            {!! Form::select('sex', $sexes, null, ['class' => 'form-control']) !!}
        </div>
    </div>
    <div class="form-group">
        {!! Form::label('genotype', 'Genotype') !!} {!! add_help('Separate genes with spaces, such as Ee Aa nCr nT. The Genetics page in the Fieldguide lists them all.') !!}
        {!! Form::text('genotype', null, ['class' => 'form-control', 'maxlength' => 500, 'required']) !!}
    </div>
    <div class="form-group">
        {!! Form::label('phenotype', 'Phenotype') !!} {!! add_help('Filled in from the genotype. You can write your own instead.') !!}
        {!! Form::text('phenotype', null, ['class' => 'form-control', 'maxlength' => 500]) !!}
    </div>
    <div class="form-group">
        {!! Form::label('anomaly', 'Abnormality') !!} {!! add_help('A non-genetic trait. Foals don\'t inherit it.') !!}
        {!! Form::select('anomaly', $anomalies, null, ['class' => 'form-control']) !!}
    </div>

    <div class="text-right">
        {!! Form::submit($sighting->id ? 'Save' : 'Add to Pool', ['class' => 'btn btn-primary']) !!}
    </div>
    {!! Form::close() !!}
@endsection

@section('scripts')
    @parent
    @include('widgets._phenotype_js')
    <script>
        $('.custom-file-input').on('change', function() {
            $(this).siblings('.custom-file-label').text(this.files.length ? this.files[0].name : 'Choose file...');
        });
    </script>
@endsection
