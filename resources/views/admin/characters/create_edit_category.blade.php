@extends('admin.layout')

@section('admin-title')
    {{ $category->id ? 'Edit' : 'Create' }} Character Category
@endsection

@section('admin-content')
    {!! breadcrumbs([
        'Admin Panel' => 'admin',
        'Character Categories' => 'admin/data/character-categories',
        ($category->id ? 'Edit' : 'Create') . ' Category' => 'admin/data/character-categories/' . ($category->id ? 'edit/' . $category->id : 'create'),
    ]) !!}

    <h1>{{ $category->id ? 'Edit' : 'Create' }} Character Category</h1>

    {!! Form::model($category, ['url' => 'admin/data/character-categories/' . ($category->id ? 'edit/' . $category->id : 'create')]) !!}
    <div class="form-group">
        {!! Form::label('name', 'Name') !!}
        {!! Form::text('name', null, ['class' => 'form-control', 'maxlength' => 100, 'required']) !!}
    </div>
    <div class="form-group">
        {!! Form::label('description', 'Description (Optional)') !!} {!! add_help('Shown at the top of the Handlers list when someone views this category.') !!}
        {!! Form::textarea('description', null, ['class' => 'form-control wysiwyg']) !!}
    </div>
    <div class="form-group">
        {!! Form::checkbox('is_visible', 1, null, ['class' => 'form-check-input', 'data-toggle' => 'toggle']) !!}
        {!! Form::label('is_visible', 'Is Visible', ['class' => 'form-check-label ml-3']) !!} {!! add_help('If turned off, players can\'t choose or search this category. Characters already in it stay there.') !!}
    </div>
    <div class="text-right">
        {!! Form::submit($category->id ? 'Save' : 'Create', ['class' => 'btn btn-primary']) !!}
    </div>
    {!! Form::close() !!}

    @if ($category->id)
        <hr />
        {!! Form::open(['url' => 'admin/data/character-categories/delete/' . $category->id, 'class' => 'text-right', 'onsubmit' => "return confirm('Delete this category? This can\\'t be undone.')"]) !!}
        {!! Form::submit('Delete Category', ['class' => 'btn btn-outline-danger btn-sm']) !!}
        {!! Form::close() !!}
    @endif
@endsection
