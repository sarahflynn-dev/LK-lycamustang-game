@extends('admin.layout')

@section('admin-title')
    Facility Levels
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'Facility Levels' => 'admin/data/facility-levels']) !!}

    <h1>Facility Levels</h1>

    <p>A Facility's level comes from the combined XP of its owner's mustangs. Group Horses don't count.</p>
    <p>Rewards go to the owner while their Facility is open. Each level pays each player once, even if the Facility closes or their mustangs change. To give Certificates, add that item as a reward. If you add rewards to a level that had none, players who are already past it get them too.</p>

    {!! Form::open(['url' => 'admin/data/facility-levels']) !!}
    <p class="small text-muted">Enter the <strong>total</strong> XP needed to reach each level. They're put in order by XP when you save.</p>
    <div class="card mb-3">
        <div class="card-body">
            <div class="xp-rows xp-levels" data-name="levels">
                @foreach (old('_token') ? old('levels', []) : $levels->toArray() as $level)
                    @include('admin.xp._level', ['index' => $loop->index, 'row' => $level])
                @endforeach
            </div>
            <a href="#" class="btn btn-outline-info btn-sm xp-add mt-2">Add Level</a>
        </div>
    </div>
    <div class="text-right mb-3">
        {!! Form::submit('Save Levels', ['class' => 'btn btn-primary']) !!}
    </div>
    {!! Form::hidden('complete', 1) !!}
    {!! Form::close() !!}

    @include('admin.xp._level_templates')
@endsection

@section('scripts')
    @parent
    @include('admin.xp._level_js')
@endsection
