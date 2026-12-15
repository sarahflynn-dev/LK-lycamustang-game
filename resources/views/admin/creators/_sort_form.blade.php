<div class="mb-4 clearfix">
    {!! Form::open(['url' => $url]) !!}
    {!! Form::hidden('sort', '', ['id' => 'sortableOrder']) !!}
    {!! Form::submit($label, ['class' => 'btn btn-primary float-right']) !!}
    {!! Form::close() !!}
</div>
