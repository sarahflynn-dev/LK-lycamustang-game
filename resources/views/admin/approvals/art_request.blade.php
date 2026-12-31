@extends('admin.layout')

@php $name = $artRequest->type == 'story' ? 'Story Art' : 'Facility Openings'; @endphp

@section('admin-title')
    {{ $artRequest->title }}
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'Approval Queue' => 'admin/queue', $name => 'admin/art-requests?type=' . $artRequest->type, e($artRequest->title) => 'admin/art-requests/' . $artRequest->id]) !!}

    <h1>
        {{ $artRequest->title }}
        <span class="float-right badge badge-{{ ['Pending' => 'secondary', 'Approved' => 'success', 'Rejected' => 'danger'][$artRequest->status] }}">{{ $artRequest->status }}</span>
    </h1>

    <p>
        {{ $artRequest->type == 'story' ? 'Art for a story' : 'A new Facility' }} from {!! $artRequest->user?->displayName !!}, sent {!! pretty_date($artRequest->created_at) !!}.
        @if ($artRequest->staff)
            Answered by {!! $artRequest->staff->displayName !!} {!! pretty_date($artRequest->updated_at) !!}.
        @endif
    </p>
    @if (!empty($artRequest->data['prompt']))
        <div class="card mb-3">
            <div class="card-body"><strong>The story asked for:</strong> {{ $artRequest->data['prompt'] }}</div>
        </div>
    @endif

    @if ($artRequest->submission)
        <div class="card mb-3">
            <div class="card-body text-center">
                @if ($artRequest->submission->hash)
                    <a href="{{ $artRequest->submission->url }}"><img src="{{ $artRequest->submission->imageUrl }}" class="mw-100" style="max-height: 70vh;" alt="{{ $artRequest->submission->title }}" /></a>
                @endif
                <h5 class="mt-3 mb-0"><a href="{{ $artRequest->submission->url }}">{{ $artRequest->submission->title }}</a></h5>
            </div>
        </div>
    @else
        <div class="alert alert-warning">The linked piece has been deleted.</div>
    @endif

    @if ($artRequest->status == 'Pending')
        {!! Form::open(['url' => 'admin/art-requests/' . $artRequest->id . '/approve']) !!}
        <div class="form-group">
            {!! Form::label('staff_comments', 'Comments (Optional)') !!} {!! add_help('Shown to the player. If you reject the piece, say what needs to change.') !!}
            {!! Form::textarea('staff_comments', null, ['class' => 'form-control', 'rows' => 3, 'maxlength' => 1000]) !!}
        </div>
        <div class="text-right">
            <button type="submit" class="btn btn-danger" formaction="{{ url('admin/art-requests/' . $artRequest->id . '/reject') }}">Reject</button>
            <button type="submit" class="btn btn-success">Approve</button>
        </div>
        {!! Form::close() !!}
    @elseif ($artRequest->staff_comments)
        <div class="card">
            <div class="card-body"><strong>Comments:</strong> {{ $artRequest->staff_comments }}</div>
        </div>
    @endif
@endsection
