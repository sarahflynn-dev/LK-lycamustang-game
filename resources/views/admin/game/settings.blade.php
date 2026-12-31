@extends('admin.layout')

@section('admin-title')
    Game Settings
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'Game Settings' => 'admin/game-settings']) !!}

    <h1>Game Settings</h1>
    <p>The numbers that pace the game. Changes apply right away.</p>

    {!! Form::open(['url' => 'admin/game-settings']) !!}
    @foreach ($sections as $section => $fields)
        <div class="card mb-3">
            <div class="card-header h2">{{ $section }}</div>
            <div class="card-body">
                @foreach ($fields as $key => $field)
                    <div class="form-group row">
                        <label for="{{ $key }}" class="col-md-8 col-form-label">
                            {{ $field['name'] }}
                            @if (!empty($field['help']))
                                <small class="form-text text-muted">{{ $field['help'] }}</small>
                            @endif
                        </label>
                        <div class="col-md-4">
                            {!! Form::number($key, App\Helpers\Game::setting($key), ['class' => 'form-control', 'id' => $key, 'min' => $field['min'], 'max' => $field['max'], 'required']) !!}
                            <small class="form-text text-muted">Starts as {{ $field['default'] }}</small>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
    <div class="text-right">
        {!! Form::submit('Save', ['class' => 'btn btn-primary']) !!}
    </div>
    {!! Form::close() !!}
@endsection
