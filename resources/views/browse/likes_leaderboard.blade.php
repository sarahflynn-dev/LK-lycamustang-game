@extends('layouts.app')

@section('title')
    {{ ucfirst(__('likes.likes')) }} Leaderboard
@endsection

@section('sidebar')
    @include('browse._sidebar')
@endsection

@section('content')
    {!! breadcrumbs([ucfirst(__('likes.likes')).' Leaderboard' => 'likes-leaderboard']) !!}
    <h1>{{ ucfirst(__('likes.likes')) }} Leaderboard</h1>
    <p>Which mustangs and handlers have been {{ __('likes.liked') }} the most? Only those whose owners take {{ __('likes.likes') }} are listed.</p>
    <p class="alert alert-warning">Remember to be kind! Harassment over {{ __('likes.likes') }} is against the rules.</p>

    <ul class="nav nav-tabs mb-3">
        @foreach (['mustangs' => 'Mustangs', 'handlers' => 'Handlers'] as $key => $label)
            <li class="nav-item">
                <a class="nav-link {{ $type == $key ? 'active' : '' }}" href="{{ url('likes-leaderboard?type='.$key) }}">{{ $label }}</a>
            </li>
        @endforeach
    </ul>

    {!! Form::open(['method' => 'GET', 'url' => 'likes-leaderboard']) !!}
    {!! Form::hidden('type', $type) !!}
    <div class="form-inline justify-content-end mb-3">
        <div class="form-group mr-2 mb-2">
            {!! Form::text('name', Request::get('name'), ['class' => 'form-control', 'placeholder' => $type == 'handlers' ? 'Handler name' : 'Mustang name or code']) !!}
        </div>
        <div class="form-group mr-2 mb-2">
            {!! Form::text('owner', Request::get('owner'), ['class' => 'form-control', 'placeholder' => 'Owner']) !!}
        </div>
        <div class="form-group mr-2 mb-2">
            {!! Form::select('sort', ['desc' => 'Most '.__('likes.liked'), 'asc' => 'Least '.__('likes.liked')], Request::get('sort'), ['class' => 'form-control']) !!}
        </div>
        <div class="form-group mb-2">
            {!! Form::submit('Search', ['class' => 'btn btn-primary']) !!}
        </div>
    </div>
    {!! Form::close() !!}

    @if ($entries->count())
        {!! $entries->render() !!}
        <div class="table-responsive">
            <table class="table table-sm likes-leaderboard">
                <thead>
                    <tr>
                        <th class="text-right" style="width: 4em;">#</th>
                        <th>{{ $type == 'handlers' ? 'Handler' : 'Mustang' }}</th>
                        <th>Owner</th>
                        <th class="text-right">{{ ucfirst(__('likes.likes')) }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($entries as $entry)
                        <tr>
                            <td class="text-right text-muted">{{ $entries->firstItem() + $loop->index }}</td>
                            <td>
                                @if (!$entry->is_visible)
                                    <i class="fas fa-eye-slash"></i>
                                @endif
                                {!! $entry->displayName !!}
                            </td>
                            <td>{!! $type == 'handlers' ? $entry->user->displayName : $entry->displayOwner !!}</td>
                            <td class="text-right"><i class="fas fa-star text-muted mr-1"></i>{{ $entry->likeTotal }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {!! $entries->render() !!}
    @else
        <p class="text-muted">No {{ $type }} found.</p>
    @endif
    <div class="text-center mt-4 small text-muted">{{ $entries->total() }} result{{ $entries->total() == 1 ? '' : 's' }} found.</div>
@endsection
