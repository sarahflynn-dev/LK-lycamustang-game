@extends('layouts.app')

@section('title')
    Page Expired
@endsection

@section('content')
    <div class="card my-4">
        <div class="card-body text-center">
            <h1>Page Expired</h1>
            <p>This page was open for too long. Go back, refresh, and try again.</p>
            <a href="{{ url('/') }}" class="btn btn-primary">Back to Home</a>
        </div>
    </div>
@endsection
