@extends('layouts.app')

@section('title')
    Handlers
@endsection

@section('sidebar')
    @include('browse._sidebar')
@endsection

@section('content')
    {!! breadcrumbs(['Handlers' => 'handlers']) !!}
    <h1>{{ $category ? $category->name : 'Handlers' }}</h1>
    @if ($category && $category->parsed_description)
        <div class="mb-3">{!! $category->parsed_description !!}</div>
    @endif

    {!! Form::open(['url' => 'handlers', 'method' => 'GET', 'class' => 'form-inline justify-content-end']) !!}
    <div class="form-group mr-3 mb-3">
        {!! Form::text('name', Request::get('name'), ['class' => 'form-control', 'placeholder' => 'Name', 'aria-label' => 'Name']) !!}
    </div>
    <div class="form-group mr-3 mb-3">
        {!! Form::text('owner', Request::get('owner'), ['class' => 'form-control', 'placeholder' => 'Owner', 'aria-label' => 'Owner']) !!}
    </div>
    @if ($categories->count())
        <div class="form-group mr-3 mb-3">
            {!! Form::select('category', ['' => 'Any Category'] + $categories->pluck('name', 'id')->all(), Request::get('category'), ['class' => 'form-control', 'aria-label' => 'Category']) !!}
        </div>
    @endif
    <div class="form-group mr-3 mb-3">
        {!! Form::select('sort', ['newest' => 'Newest First', 'oldest' => 'Oldest First', 'alpha' => 'Sort Alphabetically (A-Z)'], Request::get('sort'), ['class' => 'form-control', 'aria-label' => 'Sort']) !!}
    </div>
    <div class="form-group mb-3">
        {!! Form::submit('Search', ['class' => 'btn btn-primary']) !!}
    </div>
    {!! Form::close() !!}

    @if ($characters->count())
        {!! $characters->render() !!}
        @include('characters._grid', ['showOwner' => true])
        {!! $characters->render() !!}
        <div class="text-center mt-4 small text-muted">{{ $characters->total() }} result{{ $characters->total() == 1 ? '' : 's' }} found.</div>
    @else
        <p>No handlers found.</p>
    @endif
@endsection
