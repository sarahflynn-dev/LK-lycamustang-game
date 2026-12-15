@extends('layouts.app')

@section('title')
    Page Not Found
@endsection

@section('content')
    <div class="card my-4">
        <div class="card-body text-center">
            <h1>Page Not Found</h1>
            <p>There is nothing at this address. It may have been moved or removed.</p>
            <a href="{{ url('/') }}" class="btn btn-primary">Back to Home</a>
        </div>
    </div>
@endsection
