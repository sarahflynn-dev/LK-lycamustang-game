{!! Form::open(['url' => 'admin/mustang/image/' . $image->id . '/active']) !!}
<p>This will set this image to be the mustang's thumbnail image and the first image a user sees when they view the mustang.</p>
<p>A non-visible image cannot be set as a mustang's active image. A non-valid image can, but this is not recommended. A mustang's active image cannot be deleted.</p>

<div class="text-right">
    {!! Form::submit('Set Active', ['class' => 'btn btn-primary']) !!}
</div>
{!! Form::close() !!}
