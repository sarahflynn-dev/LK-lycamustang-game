@extends('layouts.app')

@section('title')
    Page Expired
@endsection

@section('content')
    <div class="card my-4">
        <div class="card-body text-center">
            <h1>Page Expired</h1>
            <p>The last page was open for too long, so nothing was saved. Go back, refresh that page, and try again. You may need to log in first.</p>
            <a href="#" class="btn btn-primary" onclick="history.back(); return false;">Go Back</a>
            <a href="{{ url('/') }}" class="btn btn-secondary">Back to Home</a>
        </div>
    </div>
@endsection
