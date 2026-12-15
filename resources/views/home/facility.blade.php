@extends('home.layout')

@section('home-title')
    My Facility
@endsection

@section('home-content')
    {!! breadcrumbs(['My Facility' => 'mustangs/facility']) !!}

    <h1>My Facility</h1>

    @php $facilityArt = Auth::user()->facilityArt; @endphp
    @php $canEditFacility = $facilityGallery && $facilityChoices->count(); @endphp
    <h2>
        {{ Auth::user()->settings->facility_name ?? 'Your Facility' }}
        @if ($canEditFacility)
            <button type="button" class="btn btn-outline-info btn-sm float-right" data-toggle="modal" data-target="#editFacilityModal"><i class="fas fa-pen"></i> Edit</button>
        @endif
    </h2>
    @if (!$facilityArt)
        <div class="alert alert-warning">
            Your Facility's art is no longer in the Facilities gallery, or isn't visible any more. Your Facility is hidden from the <a href="{{ url('facilities') }}">Facilities Masterlist</a> until you link another piece.
        </div>
    @endif

    @if ($canEditFacility)
        {{-- The name and art, edited in a pop-up from the Edit button --}}
        <div class="modal fade" id="editFacilityModal" tabindex="-1" role="dialog" aria-labelledby="editFacilityTitle" aria-hidden="true">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="editFacilityTitle">Edit Facility</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body">
                        {!! Form::open(['url' => 'mustangs/facility/edit']) !!}
                        @include('home._facility_form')
                        <div class="text-right">
                            {!! Form::submit('Save', ['class' => 'btn btn-primary']) !!}
                        </div>
                        {!! Form::close() !!}
                    </div>
                </div>
            </div>
        </div>
    @elseif (!$facilityArt)
        <p>You don't have any other accepted art in the Facilities gallery to link yet.</p>
    @endif

    @include('home._facility_breeding')

    <p>If you close your Facility, your mustangs go back to being a wild herd.</p>
    {!! Form::open(['url' => 'mustangs/facility']) !!}
    {!! Form::hidden('open', 0) !!}
    {!! Form::submit('Close Facility', ['class' => 'btn btn-secondary']) !!}
    {!! Form::close() !!}
@endsection
