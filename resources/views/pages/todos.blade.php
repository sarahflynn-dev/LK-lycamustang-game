@extends('layouts.app')

@section('title')
    To-dos
@endsection

@section('content')
    {!! breadcrumbs(['To-dos' => 'todos']) !!}
    <h1>To-dos</h1>
    @if ($todos->count())
        <ul class="list-group">
            @foreach ($todos as $todo)
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    {{ $todo->title }}
                    <span class="badge badge-{{ $todo->completed ? 'success' : 'secondary' }}">{{ $todo->completed ? 'Completed' : 'Not Completed' }}</span>
                </li>
            @endforeach
        </ul>
    @else
        <p>Nothing on the list.</p>
    @endif
@endsection
