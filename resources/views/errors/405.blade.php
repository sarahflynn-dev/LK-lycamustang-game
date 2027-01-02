@extends('layouts.app')

@section('title')
    Can't Open This Page
@endsection

@section('content')
    <div class="card my-4">
        <div class="card-body text-center">
            <h1>Can't Open This Page</h1>
            <p>This address only works from a button on the site. Go back to the page you were on, refresh it, and try again.</p>
            <a href="#" class="btn btn-primary" onclick="history.back(); return false;">Go Back</a>
            <a href="{{ url('/') }}" class="btn btn-secondary">Back to Home</a>
        </div>
    </div>
@endsection
