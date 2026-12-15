@extends('admin.layout')

@section('admin-title')
    Facilities
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'Facilities' => 'admin/data/facilities']) !!}

    <h1>Facilities</h1>

    <p>To open a Facility, users name it and link a piece of their art from the gallery chosen here. They can link pieces they submitted, or pieces they're credited on as a collaborator, once the piece is accepted and visible.</p>

    <div class="card mb-4">
        <div class="card-body">
            {!! Form::open(['url' => 'admin/data/facilities/gallery']) !!}
            <div class="form-group">
                {!! Form::label('facility_gallery_id', 'Facilities Gallery') !!}
                {!! Form::select('facility_gallery_id', $galleries, $galleryId, ['class' => 'form-control']) !!}
                <small class="form-text text-muted">Changing the gallery doesn't close any Facilities, but art from the old gallery stops counting. Those Facilities are hidden from the Facilities Masterlist until their owners link
                    art from the new gallery.</small>
            </div>
            <div class="text-right">
                {!! Form::submit('Save', ['class' => 'btn btn-primary']) !!}
            </div>
            {!! Form::close() !!}
        </div>
    </div>

    <h2>Open Facilities</h2>
    @if ($facilities->isEmpty())
        <p>No Facilities are open.</p>
    @else
        <div class="mb-4 logs-table">
            <div class="logs-table-header">
                <div class="row">
                    <div class="col-12 col-md-4">
                        <div class="logs-table-cell">Facility</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="logs-table-cell">Owner</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="logs-table-cell">Art</div>
                    </div>
                    <div class="col-12 col-md-2">
                        <div class="logs-table-cell">Opened</div>
                    </div>
                </div>
            </div>
            <div class="logs-table-body">
                @foreach ($facilities as $owner)
                    @php $art = $owner->facilityArt; @endphp
                    <div class="logs-table-row">
                        <div class="row flex-wrap">
                            <div class="col-12 col-md-4">
                                <div class="logs-table-cell">{{ $owner->settings->facility_name ?? 'Unnamed' }}</div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="logs-table-cell">{!! $owner->displayName !!}</div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="logs-table-cell">
                                    @if ($art)
                                        <a href="{{ $art->url }}">{{ $art->title }}</a>
                                    @else
                                        <span class="text-danger">Needs new art</span>
                                    @endif
                                </div>
                            </div>
                            <div class="col-12 col-md-2">
                                <div class="logs-table-cell">{!! $owner->settings->facility_opened_at ? pretty_date($owner->settings->facility_opened_at) : '-' !!}</div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
@endsection
