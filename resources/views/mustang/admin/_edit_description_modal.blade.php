{!! Form::open(['url' => $isGeno ? 'admin/geno/' . $mustang->id . '/description' : 'admin/mustang/' . $mustang->slug . '/description']) !!}
<div class="form-group">
    {!! Form::label('Mustang Description') !!}
    {!! Form::textarea('description', $mustang->description, ['class' => 'form-control wysiwyg']) !!}
</div>

<div class="text-right">
    {!! Form::submit('Edit', ['class' => 'btn btn-primary']) !!}
</div>
{!! Form::close() !!}

<script>
    $(document).ready(function() {
        @include('js._modal_wysiwyg')
    });
</script>
