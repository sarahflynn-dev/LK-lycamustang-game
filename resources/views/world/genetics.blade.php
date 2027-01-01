@extends('world.layout')

@section('world-title')
    Genetics
@endsection

@section('world-content')
    {!! breadcrumbs(['Encyclopedia' => 'world', 'Genetics' => 'world/genetics']) !!}
    <h1>Genetics</h1>
    <p>A guide to all alleles/loci/genotypes. Use the input box below to translate any genotype into a readable phenotype.</p>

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
    <p>All breed colors and allele combinations discovered in the Lyca Mustang.</p>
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
                @foreach ($chart as $dilute => $coats)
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

    @foreach ($guide as $group => $genes)
        <h2>{{ $group }}</h2>
        @if ($group == 'White Markings')
            <p>White-causing markings that naturally occur in this breed. (Splash (Spl_) and Rabicano (Rb_) are uniquely absent from this breed's genetics.)</p>
        @elseif ($group == 'Modifiers')
            <p>All natural markings included in this breed.</p>
        @elseif ($group == 'Mutations')
            <p>Unique marking mutations specific to the breed.</p>
        @endif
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
    <p>Non-genetic traits that appear in phenotype.</p>
    <div class="card mb-4">
        <ul class="list-group list-group-flush">
            @foreach ($anomalies as $name => $description)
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
    <p>Free to add to any coat design.</p>
    <div class="card mb-4">
        <ul class="list-group list-group-flush">
            @foreach ($freeMarkings as $name => $description)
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
