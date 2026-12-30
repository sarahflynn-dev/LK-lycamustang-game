{{-- $mustang is null when creating --}}
@php
    $choices = fn($list, $current) => ['' => 'Unknown'] + array_combine($list, $list) + ($current ? [$current => $current] : []);
@endphp
<div class="row">
    <div class="col-md-4 form-group">
        {!! Form::label('temperament', 'Temperament') !!}
        {!! Form::select('temperament', $choices(config('lorekeeper.sightings.temperaments'), $mustang?->temperament), $mustang?->temperament, ['class' => 'form-control']) !!}
    </div>
    <div class="col-md-4 form-group">
        {!! Form::label('breed', 'Breed') !!}
        {!! Form::text('breed', $mustang ? $mustang->breed : config('lorekeeper.genetics.breed'), ['class' => 'form-control', 'maxlength' => 100]) !!}
    </div>
    <div class="col-md-4 form-group">
        {!! Form::label('sex', 'Sex') !!}
        {!! Form::select('sex', $choices(config('lorekeeper.sightings.sexes'), $mustang?->sex), $mustang?->sex, ['class' => 'form-control']) !!}
    </div>
</div>
<div class="form-group">
    {!! Form::label('genotype', 'Genotype') !!} {!! add_help('Separate genes with spaces, such as Ee Aa nCr nT. The Genetics page in the Fieldguide lists them all.') !!}
    {!! Form::text('genotype', $mustang?->genotype, ['class' => 'form-control', 'maxlength' => 500]) !!}
</div>
<div class="form-group">
    {!! Form::label('phenotype', 'Phenotype') !!} {!! add_help('Filled in from the genotype. You can write your own instead.') !!}
    {!! Form::text('phenotype', $mustang?->phenotype, ['class' => 'form-control', 'maxlength' => 500]) !!}
</div>
<div class="form-group">
    {!! Form::label('anomaly', 'Abnormality') !!} {!! add_help('A non-genetic trait. Foals don\'t inherit it.') !!}
    {!! Form::select('anomaly', ['' => 'None'] + $choices(array_keys(config('lorekeeper.genetics.anomalies')), $mustang?->anomaly), $mustang?->anomaly, ['class' => 'form-control']) !!}
</div>
