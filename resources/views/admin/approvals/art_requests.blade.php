@extends('admin.layout')

@php $name = $type == 'story' ? 'Story Art' : 'Facility Openings'; @endphp

@section('admin-title')
    {{ $name }}
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'Approval Queue' => 'admin/queue', $name => 'admin/art-requests?type=' . $type]) !!}

    <h1>{{ $name }}</h1>
    <p>{{ $type == 'story' ? 'Players link a piece where a story asks for art. The story goes on once you approve it.' : 'Players name their Facility and link a piece of art. The Facility opens once you approve it.' }}</p>

    <ul class="nav nav-tabs mb-3">
        @foreach (['Pending', 'Approved', 'Rejected'] as $tab)
            <li class="nav-item"><a class="nav-link {{ $status == $tab ? 'active' : '' }}" href="{{ url('admin/art-requests?type=' . $type . '&status=' . $tab) }}">{{ $tab }}</a></li>
        @endforeach
    </ul>

    @if ($requests->count())
        <div class="dashboard-section">
            <div class="dashboard-rows approval-rows">
                @foreach ($requests as $row)
                    <div class="dashboard-row">
                        <span class="dashboard-row-text">
                            <strong>{{ $row->title }}</strong>
                            <small>{!! $row->user?->displayName !!}{!! $row->staff ? ', answered by ' . $row->staff->displayName : '' !!}</small>
                        </span>
                        <span class="queue-age">{!! pretty_date($row->status == 'Pending' ? $row->created_at : $row->updated_at) !!}</span>
                        <a href="{{ url('admin/art-requests/' . $row->id) }}" class="btn btn-outline-primary queue-button">{{ $row->status == 'Pending' ? 'Review' : 'View' }}</a>
                    </div>
                @endforeach
            </div>
        </div>
        {!! $requests->render() !!}
    @else
        <p>Nothing here.</p>
    @endif
@endsection
