{{-- An open Facility's name and art, and closing it --}}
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


@if ($facilityArt)
    <div class="d-flex align-items-center mb-3" style="clear: both;">
        @if ($facilityArt->thumbnailUrl)
            <img src="{{ $facilityArt->thumbnailUrl }}" class="rounded mr-3" style="width: 48px; height: 48px; object-fit: cover;" alt="" />
        @endif
        <div class="d-sm-flex align-items-center mr-3" style="min-width: 0;">
            <strong class="d-block mr-sm-3">{{ $facilityArt->displayTitle }}</strong>
            <span class="text-muted">{{ $facilityArt->gallery->name }}</span>
        </div>
        <a href="{{ $facilityArt->url }}" class="btn btn-outline-info btn-sm ml-auto text-nowrap">View In Gallery</a>
    </div>
@endif

{!! Form::open(['url' => 'mustangs/facility', 'onsubmit' => "return confirm('Close your Facility? You need approved art to open it again.')"]) !!}
{!! Form::hidden('open', 0) !!}
{!! Form::submit('Close Facility', ['class' => 'btn btn-secondary']) !!}
{!! Form::close() !!}
