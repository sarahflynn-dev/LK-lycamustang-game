{!! Form::open(['method' => 'GET', 'class' => 'form-inline justify-content-end mb-3']) !!}
@isset($type)
    {!! Form::hidden('type', $type) !!}
@endisset
{!! Form::text('name', Request::get('name'), ['class' => 'form-control mr-2', 'placeholder' => 'Name', 'aria-label' => 'Name']) !!}
@include('widgets._list_sort', ['default' => 'alpha', 'class' => 'mr-2 my-2 my-sm-0'])
{!! Form::submit('Search', ['class' => 'btn btn-primary']) !!}
{!! Form::close() !!}
