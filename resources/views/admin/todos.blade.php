@extends('admin.layout')

@section('admin-title')
    To-dos
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'To-dos' => 'admin/todos']) !!}
    <h1>To-dos</h1>
    <p>This list is shown publicly on the <a href="{{ url('todos') }}">to-dos page</a>.</p>

    {!! Form::open(['url' => 'admin/todos/create', 'class' => 'd-flex mb-4']) !!}
    {!! Form::text('title', null, ['class' => 'form-control mr-2', 'placeholder' => 'New to-do', 'aria-label' => 'New to-do', 'maxlength' => 200, 'required']) !!}
    {!! Form::submit('Add', ['class' => 'btn btn-primary']) !!}
    {!! Form::close() !!}

    @if ($todos->count())
        <ul class="list-group">
            @foreach ($todos as $todo)
                <li class="list-group-item d-flex align-items-center">
                    <span class="flex-grow-1">{{ $todo->title }}</span>
                    {!! Form::open(['url' => 'admin/todos/toggle/' . $todo->id]) !!}
                    {!! Form::submit($todo->completed ? 'Reopen' : 'Complete', ['class' => 'btn btn-sm btn-' . ($todo->completed ? 'secondary' : 'success')]) !!}
                    {!! Form::close() !!}
                    {!! Form::open(['url' => 'admin/todos/delete/' . $todo->id, 'class' => 'ml-2', 'onsubmit' => "return confirm('Delete this to-do?')"]) !!}
                    {!! Form::submit('Delete', ['class' => 'btn btn-sm btn-danger']) !!}
                    {!! Form::close() !!}
                </li>
            @endforeach
        </ul>
    @else
        <p>Nothing on the list.</p>
    @endif
@endsection
