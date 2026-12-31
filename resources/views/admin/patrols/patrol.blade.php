@extends('admin.layout')

@section('admin-title')
    {{ $patrol->id ? 'Edit' : 'Create' }} Patrol
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'Trail Patrols' => 'admin/data/patrols', ($patrol->id ? 'Edit' : 'Create') . ' Patrol' => 'admin/data/patrols/' . ($patrol->id ? 'edit/' . $patrol->id : 'create')]) !!}
    <h1>{{ $patrol->id ? 'Edit' : 'Create' }} Patrol</h1>

    {!! Form::model($patrol, ['url' => 'admin/data/patrols/' . ($patrol->id ? 'edit/' . $patrol->id : 'create')]) !!}
    <div class="row">
        <div class="col-md-6 form-group">
            {!! Form::label('name', 'Name') !!}
            {!! Form::text('name', null, ['class' => 'form-control', 'maxlength' => 100, 'required']) !!}
        </div>
        <div class="col-md-6 form-group">
            {!! Form::label('location_id', 'World Location') !!}
            {!! Form::select('location_id', $locations, null, ['class' => 'form-control', 'placeholder' => 'None']) !!}
        </div>
    </div>
    <div class="form-group">
        {!! Form::label('description', 'Description') !!}
        {!! Form::textarea('description', null, ['class' => 'form-control', 'rows' => 4, 'maxlength' => 5000]) !!}
    </div>
    <div class="row">
        <div class="col-md-4 form-group">
            {!! Form::label('minutes', 'Length (Minutes)') !!} {!! add_help('60 is 1 hour and 1440 is 1 day. The longest is 30 days.') !!}
            {!! Form::number('minutes', null, ['class' => 'form-control', 'min' => 1, 'max' => 43200, 'required']) !!}
        </div>
        <div class="col-md-4 form-group">
            {!! Form::label('energy', 'Energy') !!} {!! add_help('Used by each of the player\'s own horses. Group Horses never get tired.') !!}
            {!! Form::number('energy', null, ['class' => 'form-control', 'min' => 0, 'max' => 1000, 'required']) !!}
        </div>
        <div class="col-md-4 form-group">
            {!! Form::label('event_chance', 'Chance of an Event (%)') !!}
            {!! Form::number('event_chance', null, ['class' => 'form-control', 'min' => 0, 'max' => 100, 'required']) !!}
        </div>
    </div>
    <div class="row">
        <div class="col-md-6 form-group">
            {!! Form::label('stat', 'Stat Check') !!}
            {!! Form::select('stat', $stats, null, ['class' => 'form-control', 'placeholder' => 'None, it always goes well']) !!}
        </div>
        <div class="col-md-6 form-group">
            {!! Form::label('difficulty', 'Difficulty') !!} {!! add_help('A horse with this much of the stat has a 50% chance. Each point more or less changes it by 1%, from 5% up to 95%. Group Horses have 100 in everything.') !!}
            {!! Form::number('difficulty', null, ['class' => 'form-control', 'min' => 0, 'max' => 150]) !!}
        </div>
    </div>

    <h2 class="h4">Completion Rewards</h2>
    @include('admin.xp._reward_list', ['name' => 'rewards', 'rewards' => old('_token') ? old('rewards', []) : $patrol->rewards])
    <h2 class="h4 mt-3">Minimum Rewards</h2>
    @include('admin.xp._reward_list', ['name' => 'fail_rewards', 'rewards' => old('_token') ? old('fail_rewards', []) : $patrol->fail_rewards])

    <div class="form-group form-check mt-3">
        {!! Form::checkbox('is_active', 1, null, ['class' => 'form-check-input', 'id' => 'is_active']) !!}
        {!! Form::label('is_active', 'Active', ['class' => 'form-check-label']) !!} {!! add_help('Turn this off to stop new patrols. Ones already out can still finish.') !!}
    </div>
    <div class="text-right mb-4">{!! Form::submit('Save', ['class' => 'btn btn-primary']) !!}</div>
    {!! Form::close() !!}

    @if ($patrol->id)
        {!! Form::open(['url' => 'admin/data/patrols/delete/' . $patrol->id, 'class' => 'text-right', 'onsubmit' => 'return confirm("Delete this patrol and the events that only happen on it? This can\'t be undone.")']) !!}
        {!! Form::submit('Delete', ['class' => 'btn btn-danger']) !!}
        {!! Form::close() !!}
    @endif
    @include('admin.xp._level_templates')
@endsection

@section('scripts')
    @parent
    @include('admin.xp._level_js')
@endsection
