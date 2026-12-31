@extends('admin.layout')

@section('admin-title')
    Facilities
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'Facilities' => 'admin/data/facilities']) !!}

    <h1>Facilities</h1>

    <p>To open a Facility, users name it and link a piece of their art from the gallery chosen here. They can link pieces they submitted, or pieces they're credited on as a collaborator, once the piece is accepted and visible. New Facilities open once staff approve them, in <a href="{{ url('admin/art-requests?type=facility') }}">Facility Openings</a>.</p>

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

    <h2>Imports</h2>
    <p>Players trade Certificates for new Genos on <a href="{{ url('imports') }}">Imports</a>. To give out Certificates, add them as rewards in <a href="{{ url('admin/data/facility-levels') }}">Facility Levels</a>. What imports cost, and the most traits a custom one can have, are in <a href="{{ url('admin/game-settings') }}">Game Settings</a>.</p>
    <div class="card mb-4">
        <div class="card-body">
            {!! Form::open(['url' => 'admin/data/facilities/imports']) !!}
            <div class="row">
                <div class="col-md-4 form-group">
                    {!! Form::label('certificate_item_id', 'Certificate Item') !!}
                    {!! Form::select('certificate_item_id', $items, Settings::get('certificate_item_id'), ['class' => 'form-control', 'placeholder' => 'None (imports are closed)']) !!}
                </div>
                <div class="col-md-4 form-group">
                    {!! Form::label('import_rarity_id', 'Rarest Custom Coat') !!}
                    {!! Form::select('import_rarity_id', $rarities, Settings::get('import_rarity_id'), ['class' => 'form-control', 'placeholder' => 'Any']) !!}
                </div>
                <div class="col-md-4 form-group">
                    {!! Form::label('import_preset_id', 'Random Imports Draw From') !!}
                    {!! Form::select('import_preset_id', $presets, Settings::get('import_preset_id'), ['class' => 'form-control', 'placeholder' => 'Same limits as custom']) !!}
                </div>
            </div>
            <div class="text-right">
                {!! Form::submit('Save Imports', ['class' => 'btn btn-primary']) !!}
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
