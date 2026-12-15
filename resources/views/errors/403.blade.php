@extends('layouts.app')

@section('title')
    Not Allowed
@endsection

@section('content')
    <div class="card my-4">
        <div class="card-body text-center">
            <h1>Not Allowed</h1>
            <p>You do not have permission to view this page.</p>
            <a href="{{ url('/') }}" class="btn btn-primary">Back to Home</a>
        </div>
    </div>
@endsection
