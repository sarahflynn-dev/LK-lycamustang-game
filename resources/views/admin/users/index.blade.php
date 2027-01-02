@extends('admin.layout')

@section('admin-title')
    User Index
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'User Index' => 'admin/users']) !!}

    <h1>User Index</h1>

    {!! Form::open([
        'url' => 'admin/users/cooldowns/reset',
        'class' => 'float-right ml-2',
        'onsubmit' => "return confirm('Reset cooldowns for every user? This gives back breeding slots, ends the wait after failed chases, and clears mustang transfer cooldowns.')",
    ]) !!}
    {!! Form::button('<i class="fas fa-redo"></i> Reset All Cooldowns', ['type' => 'submit', 'class' => 'btn btn-outline-danger btn-sm']) !!}
    {!! Form::close() !!}
    {!! Form::open([
        'url' => 'admin/users/breeding-slots/reset',
        'class' => 'float-right ml-2',
        'onsubmit' => "return confirm('Reset breeding slots for every user? Every mustang gets its full slots for this month back.')",
    ]) !!}
    {!! Form::button('<i class="fas fa-redo"></i> Reset All Breeding Slots', ['type' => 'submit', 'class' => 'btn btn-outline-danger btn-sm']) !!}
    {!! Form::close() !!}
    <p>Click on a user's name to view/edit their information.</p>

    <div>
        {!! Form::open(['method' => 'GET', 'class' => 'form-inline justify-content-end']) !!}
        <div class="form-group mr-sm-3 mb-3">
            {!! Form::text('name', Request::get('name'), ['class' => 'form-control']) !!}
        </div>
        <div class="form-group mr-sm-3 mb-3">
            {!! Form::select('rank_id', $ranks, Request::get('rank_id'), ['class' => 'form-control']) !!}
        </div>
        <div class="form-group mr-3 mb-3">
            {!! Form::select(
                'sort',
                [
                    'alpha' => 'Sort Alphabetically (A-Z)',
                    'alpha-reverse' => 'Sort Alphabetically (Z-A)',
                    'alias' => 'Sort by Alias (A-Z)',
                    'alias-reverse' => 'Sort by Alias (Z-A)',
                    'rank' => 'Sort by Rank (Default)',
                    'newest' => 'Newest First',
                    'oldest' => 'Oldest First',
                ],
                Request::get('sort') ?: 'category',
                ['class' => 'form-control'],
            ) !!}
        </div>
        <div class="form-group mb-3">
            {!! Form::submit('Search', ['class' => 'btn btn-primary']) !!}
        </div>
        {!! Form::close() !!}
    </div>

    {!! $users->render() !!}
    <div class="mb-4 logs-table">
        <div class="logs-table-header">
            <div class="row">
                <div class="col-12 col-md-4">
                    <div class="logs-table-cell">Username</div>
                </div>
                <div class="col-4 col-md-3">
                    <div class="logs-table-cell">Alias</div>
                </div>
                <div class="col-4 col-md-2">
                    <div class="logs-table-cell">Rank</div>
                </div>
                <div class="col-4 col-md-3">
                    <div class="logs-table-cell">Joined</div>
                </div>
            </div>
        </div>
        <div class="logs-table-body">
            @foreach ($users as $user)
                <div class="logs-table-row">
                    <div class="row flex-wrap">
                        <div class="col-12 col-md-4 ">
                            <div class="logs-table-cell d-flex align-items-center flex-wrap">
                                <a href="{{ $user->adminUrl }}">{!! $user->is_banned ? '<strike>' : '' !!}{{ $user->name }}{!! $user->is_banned ? '</strike>' : '' !!}</a>
                                <a href="{{ $user->adminUrl }}" class="btn btn-link btn-sm py-0 ml-2">Edit</a>
                                {!! Form::open(['url' => 'admin/users/' . $user->name . '/cooldowns/reset', 'class' => 'd-inline', 'onsubmit' => 'return confirm(' . e(json_encode('Reset ' . $user->name . '\'s cooldowns?')) . ')']) !!}
                                {!! Form::button('Reset Cooldowns', ['type' => 'submit', 'class' => 'btn btn-link btn-sm py-0 text-danger']) !!}
                                {!! Form::close() !!}
                                {!! Form::open(['url' => 'admin/users/' . $user->name . '/breeding-slots/reset', 'class' => 'd-inline', 'onsubmit' => 'return confirm(' . e(json_encode('Reset breeding slots for ' . $user->name . '\'s mustangs?')) . ')']) !!}
                                {!! Form::button('Reset Breeding Slots', ['type' => 'submit', 'class' => 'btn btn-link btn-sm py-0 text-danger']) !!}
                                {!! Form::close() !!}
                            </div>
                        </div>
                        <div class="col-4 col-md-3">
                            <div class="logs-table-cell">{!! $user->displayAlias !!}</div>
                        </div>
                        <div class="col-4 col-md-2">
                            <div class="logs-table-cell">{!! $user->rank->displayName !!}</div>
                        </div>
                        <div class="col-4 col-md-3">
                            <div class="logs-table-cell">{!! pretty_date($user->created_at) !!}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
    {!! $users->render() !!}

    <div class="text-center mt-4 small text-muted">{{ $count }} user{{ $count == 1 ? '' : 's' }} found.</div>
@endsection
