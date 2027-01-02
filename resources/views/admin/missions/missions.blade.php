@extends('admin.layout')

@section('admin-title')
    Missions
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'Missions' => 'admin/data/missions']) !!}

    <h1>Missions</h1>

    <p>This is a list of missions users can submit to.</p>

    <div class="text-right mb-3">
        <a class="btn btn-primary" href="{{ url('admin/data/mission-categories') }}"><i class="fas fa-folder"></i> Mission Categories</a>
        <a class="btn btn-primary" href="{{ url('admin/data/missions/create') }}"><i class="fas fa-plus"></i> Create New Mission</a>
    </div>

    <div>
        {!! Form::open(['method' => 'GET', 'class' => 'form-inline justify-content-end']) !!}
        <div class="form-group mr-3 mb-3">
            {!! Form::text('name', Request::get('name'), ['class' => 'form-control', 'placeholder' => 'Name']) !!}
        </div>
        <div class="form-group mr-3 mb-3">
            {!! Form::select('mission_category_id', $categories, Request::get('mission_category_id'), ['class' => 'form-control']) !!}
        </div>
        <div class="form-group mr-3 mb-3">
            @include('widgets._list_sort', ['default' => 'oldest'])
        </div>
        <div class="form-group mb-3">{!! Form::submit('Search', ['class' => 'btn btn-primary']) !!}</div>
        {!! Form::close() !!}
    </div>

    @if (!count($missions))
        <p>No missions found.</p>
    @else
        {!! $missions->render() !!}
        <div class="mb-4 logs-table">
            <div class="logs-table-header">
                <div class="row">
                    <div class="col-4 col-md-1">
                        <div class="logs-table-cell">Active</div>
                    </div>
                    <div class="col-4 col-md-3">
                        <div class="logs-table-cell">Name</div>
                    </div>
                    <div class="col-4 col-md-3">
                        <div class="logs-table-cell">Category</div>
                    </div>
                    <div class="col-4 col-md-2">
                        <div class="logs-table-cell">Starts</div>
                    </div>
                    <div class="col-4 col-md-2">
                        <div class="logs-table-cell">Ends</div>
                    </div>
                </div>
            </div>
            <div class="logs-table-body">
                @foreach ($missions as $mission)
                    <div class="logs-table-row">
                        <div class="row flex-wrap">
                            <div class="col-2 col-md-1">
                                <div class="logs-table-cell">
                                    {!! $mission->is_active ? '<i class="text-success fas fa-check"></i>' : '' !!}
                                </div>
                            </div>
                            <div class="col-5 col-md-3 text-truncate">
                                <div class="logs-table-cell">
                                    {{ $mission->name }}
                                </div>
                            </div>
                            <div class="col-5 col-md-3">
                                <div class="logs-table-cell">
                                    {{ $mission->category ? $mission->category->name : '-' }}
                                </div>
                            </div>
                            <div class="col-4 col-md-2">
                                <div class="logs-table-cell">
                                    {!! $mission->start_at ? pretty_date($mission->start_at) : '-' !!}
                                </div>
                            </div>
                            <div class="col-4 col-md-2">
                                <div class="logs-table-cell">
                                    {!! $mission->end_at ? pretty_date($mission->end_at) : '-' !!}
                                </div>
                            </div>
                            <div class="col-3 col-md-1 text-right">
                                <div class="logs-table-cell">
                                    <a href="{{ url('admin/data/missions/edit/' . $mission->id) }}" class="btn btn-primary py-0 px-2">Edit</a>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {!! $missions->render() !!}

        <div class="text-center mt-4 small text-muted">{{ $missions->total() }} result{{ $missions->total() == 1 ? '' : 's' }} found.</div>
    @endif

@endsection

@section('scripts')
    @parent
@endsection
