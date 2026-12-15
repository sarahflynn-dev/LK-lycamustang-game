@extends('home.layout')

@section('home-title')
    My Mustangs
@endsection

@section('home-content')
    {!! breadcrumbs(['My Mustangs' => 'mustangs']) !!}

    <h1>
        My Mustangs
    </h1>

    <p>This is a list of mustangs you own. Drag and drop to rearrange them.</p>

    @include('home._mustang_list')

    @php $facilityArt = Auth::user()->facilityArt; @endphp
    <h2>{{ Auth::user()->settings->facility_name ?? 'Your Facility' }}</h2>
    @if (!$facilityArt)
        <div class="alert alert-warning">
            Your Facility's art is no longer in the Facilities gallery, or isn't visible any more. Your Facility is hidden from the <a href="{{ url('facilities') }}">Facilities Masterlist</a> until you link another piece.
        </div>
    @else
        <div class="facility-current mb-3">
            <a href="{{ $facilityArt->url }}"><img src="{{ $facilityArt->thumbnailUrl }}" alt="{{ $facilityArt->title }}" /></a>
            <div>Art: <a href="{{ $facilityArt->url }}">{{ $facilityArt->title }}</a></div>
        </div>
    @endif

    @if ($facilityGallery && $facilityChoices->count())
        <div class="card mb-3">
            <div class="card-body">
                <h3 class="h5">Edit Facility</h3>
                {!! Form::open(['url' => 'mustangs/facility/edit']) !!}
                @include('home._facility_form')
                <div class="text-right">
                    {!! Form::submit('Save', ['class' => 'btn btn-primary']) !!}
                </div>
                {!! Form::close() !!}
            </div>
        </div>
    @elseif (!$facilityArt)
        <p>You don't have any other accepted art in the Facilities gallery to link yet.</p>
    @endif

    <p>If you close your Facility, your mustangs go back to being a wild herd.</p>
    {!! Form::open(['url' => 'mustangs/facility']) !!}
    {!! Form::hidden('open', 0) !!}
    {!! Form::submit('Close Facility', ['class' => 'btn btn-secondary']) !!}
    {!! Form::close() !!}
@endsection
