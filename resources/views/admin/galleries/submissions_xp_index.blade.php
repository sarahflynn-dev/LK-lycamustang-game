@extends('admin.layout')

@section('admin-title')
    Gallery XP Queue
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'Gallery XP Queue' => 'admin/gallery/xp/pending']) !!}

    <h1>Gallery XP Queue</h1>

    <p>Art that is already in the gallery, with XP waiting for staff. This happens in galleries that accept art without a vote. Set the Effort, then give or deny the XP. Items attached to the piece are used up when it's given, and returned when it's denied.</p>

    <ul class="nav nav-tabs mb-3">
        @foreach (['pending' => 'Pending', 'awarded' => 'Given', 'denied' => 'Denied'] as $key => $label)
            <li class="nav-item">
                <a class="nav-link {{ $status == $key ? 'active' : '' }}" href="{{ url('admin/gallery/xp/' . $key) }}">{{ $label }}</a>
            </li>
        @endforeach
    </ul>

    {!! $submissions->render() !!}

    @foreach ($submissions as $key => $submission)
        @include('galleries._queue_submission', ['queue' => true])
    @endforeach

    {!! $submissions->render() !!}
    <div class="text-center mt-4 small text-muted">{{ $submissions->total() }} result{{ $submissions->total() == 1 ? '' : 's' }} found.</div>
@endsection
