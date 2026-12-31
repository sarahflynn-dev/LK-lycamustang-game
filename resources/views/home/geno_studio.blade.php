@extends('home.layout')

@section('home-title')
    Gene Studio: Dashboard
@endsection

@section('home-content')
    {!! breadcrumbs(['Mustangs' => 'mustangs', 'My Genos' => 'mustangs/genos', 'Gene Studio' => 'mustangs/genos/studio']) !!}

    <h1>Gene Studio: Dashboard</h1>

    @if ($genos->isEmpty())
        <p>You don't have any Genos with edits left.</p>
    @else
        <p>Pick a Geno to change with an item. Only Genos with edits left are listed.</p>
    @endif
    <div class="row">
        @foreach ($genos as $geno)
            <div class="col-lg-4 col-md-6 mb-3 d-flex flex-column">
                <div class="d-flex flex-grow-1">
                    @include('mustang.geno._info_card', ['geno' => $geno, 'iconLabels' => true])
                </div>
                @if ($geno->isAvailable)
                    <a href="{{ $geno->url . '/studio' }}" class="btn btn-primary btn-block mt-2"><i class="fas fa-flask" aria-hidden="true"></i> Edit<span class="sr-only"> {{ $geno->fullName }}</span></a>
                @else
                    <div class="small text-muted text-center mt-2">In a design request, trade or transfer</div>
                @endif
            </div>
        @endforeach
    </div>
@endsection
