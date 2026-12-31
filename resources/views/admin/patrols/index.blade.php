@extends('admin.layout')

@section('admin-title')
    Trail Patrols
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'Trail Patrols' => 'admin/data/patrols']) !!}
    <h1>Trail Patrols</h1>
    <p>These are the trails players can send their horses down. How many patrols a player can have out, and the bonus for bigger groups, are in <a href="{{ url('admin/game-settings') }}">Game Settings</a>.</p>
    <div class="text-right mb-3"><a class="btn btn-primary" href="{{ url('admin/data/patrols/create') }}"><i class="fas fa-plus"></i> Create Patrol</a></div>
    @if ($patrols->count())
        <div class="table-responsive">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Location</th>
                        <th>Length</th>
                        <th>Energy</th>
                        <th>Check</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($patrols as $patrol)
                        <tr>
                            <td>{{ $patrol->name }}{{ $patrol->is_active ? '' : ' (off)' }}</td>
                            <td>{{ $patrol->location->name ?? 'None' }}</td>
                            <td>{{ $patrol->length }}</td>
                            <td>{{ $patrol->energy }}</td>
                            <td>{{ $patrol->statName ? $patrol->statName . ' ' . $patrol->difficulty : 'None' }}</td>
                            <td class="text-right"><a class="btn btn-sm btn-primary" href="{{ url('admin/data/patrols/edit/' . $patrol->id) }}">Edit</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p>No patrols yet.</p>
    @endif

    <h2>Events</h2>
    <p>An event is something that happens on the way, with 2 to 4 choices. Each patrol meets one at most, picked at random.</p>
    <div class="text-right mb-3"><a class="btn btn-primary" href="{{ url('admin/data/patrols/events/create') }}"><i class="fas fa-plus"></i> Create Event</a></div>
    @if ($events->count())
        <div class="table-responsive">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Happens On</th>
                        <th>Choices</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($events as $event)
                        <tr>
                            <td>{{ $event->name }}{{ $event->is_active ? '' : ' (off)' }}</td>
                            <td>{{ $event->patrol->name ?? 'Any patrol' }}</td>
                            <td>{{ count($event->choices) }}</td>
                            <td class="text-right"><a class="btn btn-sm btn-primary" href="{{ url('admin/data/patrols/events/edit/' . $event->id) }}">Edit</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p>No events yet.</p>
    @endif
@endsection
