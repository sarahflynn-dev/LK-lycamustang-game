@extends('home.layout')

@section('home-title')
    Submit Geno
@endsection

@section('home-content')
    {!! breadcrumbs(['Submit Geno' => 'imports/new']) !!}

    <h1>Submit Geno</h1>

    <p>Import a <strong>Custom</strong>, or a "Rescue", using Certificates, or submit a <strong>Mystery Roll</strong> randomized by staff.</p>

    @if (!$queueOpen)
        <div class="alert alert-danger">Geno submissions are closed right now, so you can't start a new one. Requests you've already started are still listed below.</div>
    @endif

    @if ($genos->isEmpty())
        <div class="card">
            <div class="card-body text-center">
                You don't have any Genos to submit.
            </div>
        </div>
    @else
        <div class="row">
            @foreach ($genos as $geno)
                @php $request = $geno->designUpdate->first(); @endphp
                <div class="col-md-3 col-6 text-center mb-4 import-geno">
                    <a href="{{ $geno->url }}"><img src="{{ $geno->image->thumbnailUrl }}" class="img-thumbnail mustang-thumb" alt="Thumbnail for {{ $geno->fullName }}" /></a>
                    <div class="mt-1 h5">{!! $geno->displayName !!}</div>
                    @if ($request)
                        <a href="{{ $request->url }}" class="btn btn-sm {{ $request->status == 'Draft' ? 'btn-primary' : 'btn-outline-primary' }}">
                            {{ $request->status == 'Draft' ? 'Continue Draft' : 'View Request' }}
                        </a>
                        <div class="small text-muted mt-1">{{ $request->status == 'Draft' ? 'Not submitted yet' : 'Waiting for staff' }}</div>
                    @elseif ($queueOpen)
                        {!! Form::open(['url' => 'geno/' . $geno->id . '/approval']) !!}
                        {!! Form::submit('Start Request', ['class' => 'btn btn-sm btn-primary']) !!}
                        {!! Form::close() !!}
                    @endif
                </div>
            @endforeach
        </div>
    @endif
@endsection
