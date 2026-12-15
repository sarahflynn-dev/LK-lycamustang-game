@extends('missions.layout')

@section('missions-title')
    All Missions
@endsection

@section('content')
    {!! breadcrumbs(['Missions' => 'missions', 'All Missions' => 'missions/missions']) !!}
    <h1>All Missions</h1>

    <div>
        {!! Form::open(['method' => 'GET', 'class' => '']) !!}
        <div class="form-inline justify-content-end">
            <div class="form-group ml-3 mb-3">
                {!! Form::text('name', Request::get('name'), ['class' => 'form-control', 'placeholder' => 'Name']) !!}
            </div>
            <div class="form-group ml-3 mb-3">
                {!! Form::select('mission_category_id', $categories, Request::get('mission_category_id'), ['class' => 'form-control']) !!}
            </div>
            <div class="form-group ml-3 mb-3">
                {!! Form::select('open_missions', ['any' => 'Any Status', 'open' => 'Open Missions', 'closed' => 'Closed Missions'], Request::get('open_missions') ?? 'any', ['class' => 'form-control selectize']) !!}
            </div>
            <div class="form-inline justify-content-end">
                <div class="form-group ml-3 mb-3">
                    {!! Form::select(
                        'sort',
                        [
                            'alpha' => 'Sort Alphabetically (A-Z)',
                            'alpha-reverse' => 'Sort Alphabetically (Z-A)',
                            'category' => 'Sort by Category',
                            'newest' => 'Newest First',
                            'oldest' => 'Oldest First',
                            'start' => 'Starts Earliest',
                            'start-reverse' => 'Starts Latest',
                            'end' => 'Ends Earliest',
                            'end-reverse' => 'Ends Latest',
                        ],
                        Request::get('sort') ?: 'category',
                        ['class' => 'form-control'],
                    ) !!}
                </div>
                <div class="form-group ml-3 mb-3">
                    {!! Form::submit('Search', ['class' => 'btn btn-primary']) !!}
                </div>
            </div>
            {!! Form::close() !!}
        </div>

        {!! $missions->render() !!}
        @foreach ($missions as $mission)
            <div class="card mb-3">
                <div class="card-body">
                    @include('missions._mission_entry', ['mission' => $mission])
                </div>
            </div>
        @endforeach
        {!! $missions->render() !!}

        <div class="text-center mt-4 small text-muted">{{ $missions->total() }} result{{ $missions->total() == 1 ? '' : 's' }} found.</div>
    @endsection
