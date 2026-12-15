@extends('home.showcases.layout')

@section('showcases-title')
    All
@endsection

@section('showcases-content')
    {!! breadcrumbs([ucfirst(__('showcase.showcases')) => __('showcase.showcases') . '/' . __('showcase.showcase') . '-index']) !!}

    <h1>All {{ ucfirst(__('showcase.showcases')) }}</h1>
    <p>Members' displays of their item collections.</p>

    @if (Auth::check() && Auth::user()->hasPower('edit_inventories'))
        <div class="alert alert-info">As staff, you also see hidden {{ __('showcase.showcases') }} and those of banned members.</div>
    @endif

    {!! Form::open(['method' => 'GET', 'class' => 'form-inline justify-content-end']) !!}
    <div class="form-group mr-2 mb-3">
        {!! Form::text('name', Request::get('name'), ['class' => 'form-control', 'placeholder' => 'Name']) !!}
    </div>
    <div class="form-group mr-2 mb-3">
        {!! Form::select('sort', ['newest' => 'Newest First', 'oldest' => 'Oldest First', 'alpha' => 'Name (A-Z)', 'alpha-reverse' => 'Name (Z-A)'], Request::get('sort') ?: 'newest', ['class' => 'form-control']) !!}
    </div>
    <div class="form-group mb-3">
        {!! Form::submit('Search', ['class' => 'btn btn-primary']) !!}
    </div>
    {!! Form::close() !!}

    @if ($showcases->count())
        {!! $showcases->render() !!}
        <div class="row">
            @foreach ($showcases as $showcase)
                @include('home.showcases._card')
            @endforeach
        </div>
        {!! $showcases->render() !!}
    @else
        <p class="text-muted">No {{ __('showcase.showcases') }} found.</p>
    @endif
    <div class="text-center mt-4 small text-muted">{{ $showcases->total() }} result{{ $showcases->total() == 1 ? '' : 's' }} found.</div>
@endsection
