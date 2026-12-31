@extends('admin.layout')

@section('admin-title')
    {{ $mission->id ? 'Edit' : 'Create' }} Missions
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'Missions' => 'admin/data/missions', ($mission->id ? 'Edit' : 'Create') . ' Mission' => $mission->id ? 'admin/data/missions/edit/' . $mission->id : 'admin/data/missions/create']) !!}

    <h1>{{ $mission->id ? 'Edit' : 'Create' }} Mission
        @if ($mission->id)
            <a href="#" class="btn btn-danger float-right delete-mission-button">Delete Mission</a>
        @endif
    </h1>

    {!! Form::open(['url' => $mission->id ? 'admin/data/missions/edit/' . $mission->id : 'admin/data/missions/create', 'files' => true]) !!}

    <h3>Basic Information</h3>

    <div class="row">
        <div class="col-md-8">
            <div class="form-group">
                {!! Form::label('Name') !!}
                {!! Form::text('name', $mission->name, ['class' => 'form-control']) !!}
            </div>
        </div>
        <div class="col-md">
            <div class="form-group">
                {!! Form::label('Prefix (Optional)') !!} {!! add_help('This is used to label submissions associated with this mission in the gallery.') !!}
                {!! Form::text('prefix', $mission->prefix, ['class' => 'form-control']) !!}
            </div>
        </div>
    </div>

    <div class="form-group">
        {!! Form::label('World Page Image (Optional)') !!} {!! add_help('This image is used only on the world information pages.') !!}
        <div class="custom-file">
            {!! Form::label('image', 'Choose file...', ['class' => 'custom-file-label']) !!}
            {!! Form::file('image', ['data-crop', 'class' => 'custom-file-input']) !!}
        </div>
        <div class="text-muted">Recommended size: 100px x 100px</div>
        @if ($mission->has_image)
            <div class="form-check">
                {!! Form::checkbox('remove_image', 1, false, ['class' => 'form-check-input']) !!}
                {!! Form::label('remove_image', 'Remove current image', ['class' => 'form-check-label']) !!}
            </div>
        @endif
    </div>

    <div class="form-group">
        {!! Form::label('Mission Category (Optional)') !!}
        {!! Form::select('mission_category_id', $categories, $mission->mission_category_id, ['class' => 'form-control']) !!}
    </div>

    <div class="form-group">
        {!! Form::label('Summary (Optional)') !!} {!! add_help('This is a short blurb that shows up on the consolidated missions page. HTML cannot be used here.') !!}
        {!! Form::text('summary', $mission->summary, ['class' => 'form-control', 'maxLength' => 250]) !!}
    </div>

    <div class="form-group">
        {!! Form::label('Description (Optional)') !!} {!! add_help('This is a full description of the mission that shows up on the full mission page.') !!}
        {!! Form::textarea('description', $mission->description, ['class' => 'form-control wysiwyg']) !!}
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="form-group">
                {!! Form::label('start_at', 'Start Time (Optional)') !!} {!! add_help('Missions cannot be submitted to the queue before the starting time.') !!}
                {!! Form::text('start_at', $mission->start_at, ['class' => 'form-control datepicker']) !!}
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group">
                {!! Form::label('end_at', 'End Time (Optional)') !!} {!! add_help('Missions cannot be submitted to the queue after the ending time.') !!}
                {!! Form::text('end_at', $mission->end_at, ['class' => 'form-control datepicker']) !!}
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="form-group">
                {!! Form::checkbox('hide_before_start', 1, $mission->id ? $mission->hide_before_start : 0, ['class' => 'form-check-input', 'data-toggle' => 'toggle']) !!}
                {!! Form::label('hide_before_start', 'Hide Before Start Time', ['class' => 'form-check-label ml-3']) !!} {!! add_help('If hidden, the mission will not be shown on the mission list before the starting time is reached. A starting time needs to be set.') !!}
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group">
                {!! Form::checkbox('hide_after_end', 1, $mission->id ? $mission->hide_after_end : 0, ['class' => 'form-check-input', 'data-toggle' => 'toggle']) !!}
                {!! Form::label('hide_after_end', 'Hide After End Time', ['class' => 'form-check-label ml-3']) !!} {!! add_help('If hidden, the mission will not be shown on the mission list after the ending time is reached. An end time needs to be set.') !!}
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group">
                {!! Form::checkbox('is_active', 1, $mission->id ? $mission->is_active : 1, ['class' => 'form-check-input', 'data-toggle' => 'toggle']) !!}
                {!! Form::label('is_active', 'Is Active', ['class' => 'form-check-label ml-3']) !!} {!! add_help('Missions that are not active will be hidden from the mission list. The start/end time hide settings override this setting, i.e. if this is set to active, it will still be hidden outside of the start/end times.') !!}
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group">
                {!! Form::checkbox('staff_only', 1, $mission->id ? $mission->staff_only : 0, ['class' => 'form-check-input', 'data-toggle' => 'toggle']) !!}
                {!! Form::label('staff_only', 'Staff Only', ['class' => 'form-check-label ml-3']) !!} {!! add_help('If this is set, the mission will only be visible to staff, and only they will be able to submit to it.') !!}
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group">
                {!! Form::checkbox('facility_only', 1, $mission->id ? $mission->facility_only : 0, ['class' => 'form-check-input', 'data-toggle' => 'toggle']) !!}
                {!! Form::label('facility_only', 'Facility Only', ['class' => 'form-check-label ml-3']) !!} {!! add_help('Turn this on for missions with riding, tack or equestrian facilities. Only users with an open Facility will be able to enter. Wild herds can still see the mission.') !!}
            </div>
        </div>
    </div>

    <div class="form-group">
        {!! Form::label('Hide Entries (Optional)') !!} {!! add_help('Hide entries to this mission until the mission ends, or forever. <strong>Hiding until the mission ends requires a set end time.</strong>') !!}
        {!! Form::select('hide_submissions', [0 => 'Submissions Visible After Approval', 1 => 'Hide Entries Until Mission Ends', 2 => 'Hide Entries Always'], $mission->hide_submissions, ['class' => 'form-control']) !!}
    </div>

    @include('widgets._prerequisite_select', ['object' => $mission, 'help' => 'What a player needs before they can enter this mission.'])

    <h3>Rewards</h3>
    <p>Rewards are credited on a per-user basis. Mods are able to modify the specific rewards granted at approval time.</p>
    <p>You can add loot tables containing any kind of currencies (both user- and mustang-attached), but be sure to keep track of which are being distributed! Mustang-only currencies cannot be given to users.</p>
    @include('widgets._loot_select', ['loots' => $mission->rewards, 'showLootTables' => true, 'showRaffles' => true, 'showRecipes' => true, 'showGenos' => true])

    <div class="row">
        <div class="col-md-8 form-group">
            {!! Form::label('character_category_id', 'Character Category Reward (Optional)') !!} {!! add_help('Players choose one of their human characters when they submit an entry. It joins this category when the entry is approved, replacing any category it had.') !!}
            {!! Form::select('character_category_id', $characterCategories, $mission->character_category_id, ['class' => 'form-control', 'placeholder' => 'None']) !!}
        </div>
        <div class="col-md-4 form-group">
            {!! Form::label('character_category_limit', 'Characters per Entry') !!} {!! add_help('The most characters a player can choose for one entry.') !!}
            {!! Form::number('character_category_limit', $mission->character_category_limit ?? 1, ['class' => 'form-control', 'min' => 1, 'max' => 50]) !!}
        </div>
    </div>

    <div class="text-right">
        {!! Form::submit($mission->id ? 'Edit' : 'Create', ['class' => 'btn btn-primary']) !!}
    </div>

    {!! Form::close() !!}

    @include('widgets._loot_select_row', ['showLootTables' => true, 'showRaffles' => true, 'showRecipes' => true, 'showGenos' => true])

    @if ($mission->id)
        <h3>Preview</h3>
        <div class="card mb-3">
            <div class="card-body">
                @include('missions._mission_entry', ['mission' => $mission])
            </div>
        </div>
    @endif
@endsection

@section('scripts')
    @parent
    @include('js._loot_js', ['showLootTables' => true, 'showRaffles' => true, 'showRecipes' => true, 'showGenos' => true])
    @include('widgets._datetimepicker_js')
    <script>
        $(document).ready(function() {
            $('.delete-mission-button').on('click', function(e) {
                e.preventDefault();
                loadModal("{{ url('admin/data/missions/delete') }}/{{ $mission->id }}", 'Delete Mission');
            });
        });
    </script>
@endsection
