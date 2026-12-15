@extends('layouts.app')

@section('title')
    Facilities
@endsection

@section('sidebar')
    @include('browse._sidebar')
@endsection

@section('content')
    {!! breadcrumbs(['Masterlist' => 'masterlist', 'Facilities' => 'facilities']) !!}
    <h1>Facilities</h1>

    <p>Every open Facility in the Wilds.</p>

    <div>
        {!! Form::open(['method' => 'GET', 'class' => 'form-inline justify-content-end']) !!}
        <div class="form-group mr-3 mb-3">
            {!! Form::text('name', Request::get('name'), ['class' => 'form-control', 'placeholder' => 'Facility or owner']) !!}
        </div>
        <div class="form-group mr-3 mb-3">
            {!! Form::select('sort', ['newest' => 'Newest First', 'oldest' => 'Oldest First', 'alpha' => 'Name (A-Z)'], Request::get('sort') ?: 'newest', ['class' => 'form-control']) !!}
        </div>
        <div class="form-group mb-3">
            {!! Form::submit('Search', ['class' => 'btn btn-primary']) !!}
        </div>
        {!! Form::close() !!}
    </div>

    @if ($facilities->isEmpty())
        <p>No Facilities found.</p>
    @else
        {!! $facilities->render() !!}
        <div class="row">
            @foreach ($facilities as $owner)
                @php $art = $owner->settings->facilitySubmission; @endphp
                <div class="col-md-3 col-6 mb-4 text-center facility-card">
                    <a href="{{ $art->url }}"><img src="{{ $art->thumbnailUrl }}" class="img-thumbnail facility-thumb" alt="{{ $owner->settings->facility_name }}" /></a>
                    <div class="h5 mt-2 mb-0">{{ $owner->settings->facility_name }}</div>
                    <div class="small">{!! $owner->displayName !!}</div>
                </div>
            @endforeach
        </div>
        {!! $facilities->render() !!}
        <div class="text-center mt-4 small text-muted">{{ $facilities->total() }} result{{ $facilities->total() == 1 ? '' : 's' }} found.</div>
    @endif
@endsection
