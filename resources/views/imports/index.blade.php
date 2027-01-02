@extends('home.layout')

@section('home-title')
    Imports
@endsection

@section('home-content')
    {!! breadcrumbs(['Imports' => 'imports']) !!}
    <h1>Imports</h1>

    @if (!$certificate)
        <p>Imports aren't open yet. Check back soon.</p>
    @else
        <p>Trade {!! $certificate->displayName !!} for a new Geno. You get them as your <a href="{{ url('mustangs') }}">Facility</a> levels up. You have <strong>{{ number_format($owned) }}</strong>.</p>

        <div class="card mb-4">
            <div class="card-body">
                <h2 class="h4">Random Import</h2>
                <p>A Geno drawn at random. It costs <strong>{{ $randomCost }}</strong>.</p>
                {!! Form::open(['url' => 'imports/random', 'onsubmit' => "return confirm('Spend " . $randomCost . " on a random Geno?')"]) !!}
                <button type="submit" class="btn btn-primary" {{ $owned < $randomCost ? 'disabled' : '' }}>Import a Random Geno</button>
                {!! Form::close() !!}
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <h2 class="h4">Custom Import</h2>
                <p>A Geno you design yourself. It costs <strong>{{ $customCost }}</strong>.</p>
                {!! Form::open(['url' => 'imports/custom', 'id' => 'importForm', 'onsubmit' => "return confirm('Spend " . $customCost . " on this Geno?')"]) !!}
                <div class="row">
                    <div class="col-md-4 form-group">
                        {!! Form::label('sex', 'Sex') !!}
                        {!! Form::select('sex', ['Stallion' => 'Stallion', 'Mare' => 'Mare'], null, ['class' => 'form-control', 'required']) !!}
                    </div>
                    <div class="col-md-4 form-group">
                        {!! Form::label('subtype_id', 'Build') !!}
                        {!! Form::select('subtype_id', $choices['builds'], null, ['class' => 'form-control', 'required']) !!}
                    </div>
                    <div class="col-md-4 form-group">
                        {!! Form::label('temperament', 'Temperament') !!}
                        {!! Form::select('temperament', ['Wild' => 'Wild', 'Domestic' => 'Domestic'], null, ['class' => 'form-control', 'required']) !!}
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 form-group">
                        {!! Form::label('base', 'Base') !!}
                        {!! Form::select('base', $choices['bases'], null, ['class' => 'form-control', 'required']) !!}
                    </div>
                    <div class="col-md-6 form-group">
                        {!! Form::label('coat', 'Coat Color') !!}
                        {!! Form::select('coat', $choices['coats'], null, ['class' => 'form-control', 'required']) !!}
                    </div>
                </div>
                @foreach (['markings' => 'Marking or Modifier', 'mutations' => 'Mutation', 'anomalies' => 'Abnormality'] as $field => $label)
                    @if ($limits[$field])
                        <div class="row">
                            @foreach (range(0, $limits[$field] - 1) as $index)
                                <div class="col-md-4 form-group">
                                    <label for="{{ $field . $index }}">{{ $label }}{{ $limits[$field] > 1 ? ' ' . ($index + 1) : '' }}</label>
                                    {!! Form::select($field . '[' . $index . ']', $choices[$field], null, ['class' => 'form-control', 'placeholder' => 'None', 'id' => $field . $index]) !!}
                                </div>
                            @endforeach
                        </div>
                    @endif
                @endforeach
                <p class="small text-muted">Some traits only show in the right place: Flaxen on chestnut, Silver on bay and black, Holstein with Tobiano or Overo, Primal with Dun, Merle and Tortoiseshell with Roan, and Striped with both Merle and Roan. Others are still carried and can be passed on. See <a
                        href="{{ url('world/genetics') }}">Genetics</a>.</p>

                <div class="alert alert-secondary" id="importPreview" role="status" hidden></div>
                <button type="submit" class="btn btn-primary" {{ $owned < $customCost ? 'disabled' : '' }}>Import This Geno</button>
                {!! Form::close() !!}
            </div>
        </div>
        <p>Once you have a Geno, draw it and send it in from <a href="{{ url('imports/new') }}">Submit Geno</a> to turn it into a mustang.</p>
    @endif
@endsection

@section('scripts')
    @parent
    <script>
        $(document).ready(function() {
            // Shows what the design looks like as it's changed
            var $form = $('#importForm');
            var latest = 0;
            if (!$form.length) return;

            function preview() {
                var request = ++latest;
                $.getJSON('{{ url('imports/preview') }}', $form.find('select').serialize()).done(function(result) {
                    if (request !== latest) return;
                    var $preview = $('#importPreview').prop('hidden', false).empty().toggleClass('alert-warning', Boolean(result.error)).toggleClass('alert-secondary', !result.error);
                    if (result.error) {
                        $preview.text(result.error);
                    } else {
                        $preview.append($('<strong>').text(result.phenotype), $('<div class="small">').text(result.genotype));
                    }
                });
            }
            $form.on('change', 'select', preview);
            preview();
        });
    </script>
@endsection
