@extends('admin.layout')

@section('admin-title')
    {{ $preset->id ? 'Edit' : 'Create' }} Random Geno
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'Random Genos' => 'admin/data/random-genos', ($preset->id ? 'Edit' : 'Create') . ' Random Geno' => 'admin/data/random-genos/' . ($preset->id ? 'edit/' . $preset->id : 'create')]) !!}
    <h1>{{ $preset->id ? 'Edit' : 'Create' }} Random Geno</h1>

    {!! Form::model($preset, ['url' => 'admin/data/random-genos/' . ($preset->id ? 'edit/' . $preset->id : 'create')]) !!}
    <div class="form-group">
        {!! Form::label('name', 'Name') !!} {!! add_help('Players see this in their reward message.') !!}
        {!! Form::text('name', null, ['class' => 'form-control', 'maxlength' => 100, 'required']) !!}
    </div>
    <div class="row">
        <div class="col-md-6 form-group">
            {!! Form::label('rarity_id', 'Rarest Base Coat') !!} {!! add_help('Each coat\'s rarity comes from its trait. Common draws only Common coats, Rare draws Common or Rare, and so on.') !!}
            {!! Form::select('rarity_id', $rarities, null, ['class' => 'form-control', 'placeholder' => 'Any']) !!}
        </div>
        <div class="col-md-6 form-group">
            {!! Form::label('temperament', 'Temperament') !!}
            {!! Form::select('temperament', ['Wild' => 'Wild', 'Domestic' => 'Domestic'], null, ['class' => 'form-control', 'placeholder' => 'Random']) !!}
        </div>
    </div>
    <div class="row">
        <div class="col-md-4 form-group">
            {!! Form::label('max_markings', 'Most Markings') !!} {!! add_help('White markings and modifiers together.') !!}
            {!! Form::number('max_markings', null, ['class' => 'form-control', 'min' => 0, 'max' => 12, 'required']) !!}
        </div>
        <div class="col-md-4 form-group">
            {!! Form::label('max_mutations', 'Most Mutations') !!}
            {!! Form::number('max_mutations', null, ['class' => 'form-control', 'min' => 0, 'max' => 10, 'required']) !!}
        </div>
        <div class="col-md-4 form-group">
            {!! Form::label('max_anomalies', 'Most Abnormalities') !!}
            {!! Form::number('max_anomalies', null, ['class' => 'form-control', 'min' => 0, 'max' => 5, 'required']) !!}
        </div>
    </div>
    <p>Each Geno gets a random amount, from none up to these limits. Carried genes count too. Rarer traits come up less often, and one reward gives up to {{ App\Services\GenoGenerator::MAX_QUANTITY }} Genos at a time.</p>
    <div class="text-right mb-4">{!! Form::submit('Save', ['class' => 'btn btn-primary']) !!}</div>
    {!! Form::close() !!}

    @if ($preset->id)
        <h2>Examples</h2>
        <p>Refresh the page to draw five more. These aren't given to anyone.</p>
        <div class="table-responsive">
            <table class="table table-sm">
                <tbody>
                    @foreach ($examples as $example)
                        <tr>
                            <td>{{ $example['sex'] }}, {{ $example['temperament'] }}</td>
                            <td>{{ $example['genotype'] }}</td>
                            <td>{{ $example['phenotype'] }}{{ $example['anomalies'] ? ', ' . implode(', ', $example['anomalies']) : '' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($uses)
            <p>This is a reward for {{ implode(' and ', $uses) }}, so it can't be deleted.</p>
        @else
            {!! Form::open(['url' => 'admin/data/random-genos/delete/' . $preset->id, 'class' => 'text-right', 'onsubmit' => 'return confirm("Delete this random Geno? This can\'t be undone.")']) !!}
            {!! Form::submit('Delete', ['class' => 'btn btn-danger']) !!}
            {!! Form::close() !!}
        @endif
    @endif
@endsection
