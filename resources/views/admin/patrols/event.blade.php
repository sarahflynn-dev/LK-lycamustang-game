@extends('admin.layout')

@section('admin-title')
    {{ $event->id ? 'Edit' : 'Create' }} Event
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'Trail Patrols' => 'admin/data/patrols', ($event->id ? 'Edit' : 'Create') . ' Event' => 'admin/data/patrols/events/' . ($event->id ? 'edit/' . $event->id : 'create')]) !!}
    <h1>{{ $event->id ? 'Edit' : 'Create' }} Event</h1>

    {!! Form::open(['url' => 'admin/data/patrols/events/' . ($event->id ? 'edit/' . $event->id : 'create')]) !!}
    <div class="row">
        <div class="col-md-6 form-group">
            {!! Form::label('name', 'Name') !!} {!! add_help('Only staff see this.') !!}
            {!! Form::text('name', old('name', $event->name), ['class' => 'form-control', 'maxlength' => 100, 'required']) !!}
        </div>
        <div class="col-md-6 form-group">
            {!! Form::label('patrol_id', 'Happens On') !!}
            {!! Form::select('patrol_id', $patrols, old('patrol_id', $event->patrol_id), ['class' => 'form-control', 'placeholder' => 'Any patrol']) !!}
        </div>
    </div>
    <div class="form-group">
        {!! Form::label('text', 'What Happens') !!}
        {!! Form::textarea('text', old('text', $event->text), ['class' => 'form-control', 'rows' => 4, 'maxlength' => 5000, 'required']) !!}
    </div>

    <h2 class="h4">Choices</h2>
    <p>Fill in at least 2. Leave the others blank. These rewards are added to what the patrol brings back.</p>
    @foreach (range(0, \App\Models\Patrol\PatrolEvent::MAX_CHOICES - 1) as $index)
        @php
            $choice = old('_token') ? old('choices.' . $index, []) : $event->choices[$index] ?? [];
            $field = 'choices[' . $index . ']';
        @endphp
        <div class="card mb-3">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label for="name{{ $index }}">Choice {{ $index + 1 }}</label>
                        <input type="text" name="{{ $field }}[name]" id="name{{ $index }}" value="{{ $choice['name'] ?? '' }}" class="form-control" maxlength="150" {{ $index < 2 ? 'required' : '' }} />
                    </div>
                    <div class="col-md-3 form-group">
                        <label for="stat{{ $index }}">Stat Check</label>
                        {!! Form::select($field . '[stat]', $stats, $choice['stat'] ?? null, ['class' => 'form-control', 'placeholder' => 'Always works', 'id' => 'stat' . $index]) !!}
                    </div>
                    <div class="col-md-3 form-group">
                        <label for="difficulty{{ $index }}">Difficulty</label>
                        <input type="number" name="{{ $field }}[difficulty]" id="difficulty{{ $index }}" value="{{ $choice['difficulty'] ?? 0 }}" class="form-control" min="0" max="150" />
                    </div>
                </div>
                <div class="row">
                    @foreach (['pass' => 'If It Works', 'fail' => 'If It Doesn\'t'] as $key => $label)
                        <div class="col-md-6">
                            <div class="form-group mb-2">
                                <label for="{{ $key . $index }}">{{ $label }}</label>
                                <textarea name="{{ $field }}[{{ $key }}_text]" id="{{ $key . $index }}" class="form-control" rows="3" maxlength="3000">{{ $choice[$key . '_text'] ?? '' }}</textarea>
                            </div>
                            @include('admin.xp._reward_list', ['name' => $field . '[' . $key . '_rewards]', 'rewards' => $choice[$key . '_rewards'] ?? []])
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endforeach

    <div class="form-group form-check">
        {!! Form::checkbox('is_active', 1, old('_token') ? old('is_active') : $event->is_active, ['class' => 'form-check-input', 'id' => 'is_active']) !!}
        {!! Form::label('is_active', 'Active', ['class' => 'form-check-label']) !!}
    </div>
    <div class="text-right mb-4">{!! Form::submit('Save', ['class' => 'btn btn-primary']) !!}</div>
    {!! Form::close() !!}

    @if ($event->id)
        {!! Form::open(['url' => 'admin/data/patrols/events/delete/' . $event->id, 'class' => 'text-right', 'onsubmit' => 'return confirm("Delete this event? This can\'t be undone.")']) !!}
        {!! Form::submit('Delete', ['class' => 'btn btn-danger']) !!}
        {!! Form::close() !!}
    @endif
    @include('admin.xp._level_templates')
@endsection

@section('scripts')
    @parent
    @include('admin.xp._level_js')
@endsection
