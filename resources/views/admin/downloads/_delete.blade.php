{!! Form::open(['url' => 'admin/downloads/delete/' . $download->id]) !!}

<p>You are about to delete <strong>{{ $download->name }}</strong>, with its preview and {{ $download->files_count }} {{ Str::plural('file', $download->files_count) }}. This is not reversible. To hide it from members instead, turn off Published.</p>
<p>Are you sure you want to delete <strong>{{ $download->name }}</strong>?</p>

<div class="text-right">
    {!! Form::submit('Delete Base', ['class' => 'btn btn-danger']) !!}
</div>

{!! Form::close() !!}
