@extends('world.layout')

@section('world-title')
    Genetics
@endsection

@section('world-content')
    {!! breadcrumbs(['Encyclopedia' => 'world', 'Genetics' => 'world/genetics']) !!}
    <h1>Genetics</h1>
    <p>Here is a simple guide to alleles/loci/genotypes. Use the input box below to translate any genotype into a readable pheno.</p>

    <div class="card mb-4">
        <div class="card-body">
            <h3>Geno Translator</h3>
            {!! Form::open(['url' => 'world/genetics', 'method' => 'GET']) !!}
            <div class="input-group">
                {!! Form::text('genotype', $genotype, ['class' => 'form-control', 'placeholder' => 'Ee Aa nCr nT', 'aria-label' => 'Genotype', 'maxlength' => 500]) !!}
                <div class="input-group-append">
                    {!! Form::submit('Read', ['class' => 'btn btn-primary']) !!}
                </div>
            </div>
            {!! Form::close() !!}
            @if ($result)
                @if ($result['errors'])
                    <ul class="mb-0 mt-3">
                        @foreach ($result['errors'] as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                @else
                    <div class="mt-3"><strong>Genotype:</strong> {{ $result['genotype'] }}</div>
                    <div><strong>Phenotype:</strong> {{ $result['phenotype'] }}</div>
                @endif
            @endif
        </div>
    </div>

    <h2>Coat Colors</h2>
    <p>The base coat comes from the first two genes: Chestnut is ee, Bay is E with A, and Black is E with aa. Dilutes then change it. Pearl needs two copies to show, unless it's paired with Cream. In the chart, _ means the second copy can be anything.</p>
    <div class="table-responsive mb-4">
        <table class="table table-striped genetics-chart">
            <thead>
                <tr>
                    <th>Dilute</th>
                    <th>Chestnut</th>
                    <th>Bay</th>
                    <th>Black</th>
                </tr>
            </thead>
            <tbody>
                @foreach (App\Helpers\Genetics::chart() as $dilute => $coats)
                    <tr>
                        <td><strong>@include('world._genetics_trait', ['label' => $dilute])</strong></td>
                        @foreach ($coats as [$name, $genes])
                            <td>
                                {{ $name }}
                                <div class="text-muted">{{ $genes }}</div>
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @foreach (config('lorekeeper.genetics.guide') as $group => $genes)
        <h2>{{ $group }}</h2>
        <div class="card mb-4">
            <ul class="list-group list-group-flush">
                @foreach ($genes as $name => [$symbol, $description])
                    <li class="list-group-item">
                        <strong>@include('world._genetics_trait', ['label' => $name])</strong> <span class="badge badge-secondary">{{ $symbol }}</span>
                        @if ($description)
                            <div>{{ $description }}</div>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endforeach

    <h2>Abnormalities</h2>
    <p>Abnormalities aren't genetic, so they aren't part of a genotype and can't be passed on.</p>
    <div class="card mb-4">
        <ul class="list-group list-group-flush">
            @foreach (config('lorekeeper.genetics.anomalies') as $name => $description)
                <li class="list-group-item">
                    <strong>@include('world._genetics_trait', ['label' => $name])</strong>
                    @if ($description)
                        <div>{{ $description }}</div>
                    @endif
                </li>
            @endforeach
        </ul>
    </div>

    <h2>Free Markings</h2>
    <p>Any horse can have these.</p>
    <div class="card mb-4">
        <ul class="list-group list-group-flush">
            @foreach (config('lorekeeper.genetics.free_markings') as $name => $description)
                <li class="list-group-item">
                    <strong>@include('world._genetics_trait', ['label' => $name])</strong>
                    @if ($description)
                        <div>{{ $description }}</div>
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
@endsection
