@extends('admin.layout')

@section('admin-title')
    XP &amp; Levels
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'XP & Levels' => 'admin/data/xp']) !!}

    <h1>XP &amp; Levels</h1>

    <p>Customize the amount of XP that mustangs and/or handlers get from one gallery submission.</p>

    <p class="small text-muted">
        Art that has already been sent in keeps the values it had. Item addons are set on each item: add the {!! \App\Models\Item\ItemTagType::badge('gallery_addon_mustang') !!} or {!! \App\Models\Item\ItemTagType::badge('gallery_addon_handler') !!} tag from the
        item's edit page, then enter its XP.
    </p>

    {!! Form::open(['url' => 'admin/data/xp']) !!}
    @foreach ([0 => ['For Each Character', 'Asked for every mustang and handler in the piece.'], 1 => ['For the Whole Piece', 'Asked once, then added to every mustang and handler earning XP.']] as $shared => [$heading, $text])
        <h2 class="h3">{{ $heading }}</h2>
        <p>{{ $text }}</p>
        <div class="row">
            @foreach ($fields->where('is_shared', $shared) as $field)
                <div class="col-lg-6 mb-3">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="form-group mb-2">
                                <label for="field-{{ $field->id }}" class="small text-muted mb-1">Field name{{ $field->is_staff_only ? ' (only staff can set this)' : '' }}</label>
                                {!! Form::text('fields[' . $field->id . '][name]', $field->name, ['class' => 'form-control font-weight-bold', 'id' => 'field-' . $field->id, 'maxlength' => 100, 'required']) !!}
                            </div>
                            <div class="xp-rows xp-sortable" data-name="fields[{{ $field->id }}][options]">
                                @foreach (old('_token') ? old('fields.' . $field->id . '.options', []) : $field->options->toArray() as $option)
                                    @include('admin.xp._row', ['name' => 'fields[' . $field->id . '][options]', 'index' => $loop->index, 'row' => $option, 'sortable' => true])
                                @endforeach
                            </div>
                            <a href="#" class="btn btn-outline-info btn-sm xp-add mt-2">Add Option</a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endforeach

    <h2 class="h3">Levels</h2>
    <p>Enter the <strong>total</strong> XP needed to reach each level. One has to start at 0. They're put in order by XP when you save.</p>
    <p>Rewards go to the owner of the mustang or handler as soon as it reaches the level, once per character. Characters already past a level don't get rewards you add to it later.</p>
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
        {!! Form::submit('Save All', ['class' => 'btn btn-primary']) !!}
    </div>
    {!! Form::hidden('complete', 1) !!}
    {!! Form::close() !!}

    <template id="xpOptionRow">@include('admin.xp._row', ['name' => 'NAME', 'index' => 'INDEX', 'row' => [], 'sortable' => true])</template>
    <template id="xpLevelRow">@include('admin.xp._level', ['index' => 'INDEX', 'row' => []])</template>
    <template id="xpRewardRow">@include('admin.xp._reward', ['name' => 'NAME', 'rewardIndex' => 'INDEX', 'reward' => []])</template>
    @foreach ($choices as $type => $list)
        <template id="xpChoices{{ $type }}">
            <option value="">Select</option>
            @foreach ($list as $id => $name)
                <option value="{{ $id }}">{{ $name }}</option>
            @endforeach
        </template>
    @endforeach
@endsection

@section('scripts')
    @parent
    <script>
        $(document).ready(function() {
            // Numbers for new rows only have to differ from the ones on the page
            var next = 1000;

            $('.xp-sortable').sortable({
                items: '.xp-row',
                handle: '.xp-handle',
                axis: 'y'
            });

            $('.xp-add').on('click', function(e) {
                e.preventDefault();
                var $rows = $(this).siblings('.xp-rows');
                var html = $($rows.hasClass('xp-sortable') ? '#xpOptionRow' : '#xpLevelRow').html();
                var $row = $($.trim(html.replace(/NAME/g, $rows.data('name')).replace(/INDEX/g, next++)));
                $rows.append($row);
                $row.find('input[type="text"]').trigger('focus');
            });

            // Rewards: the second list depends on the type
            function fillChoices($reward) {
                var $id = $reward.find('.xp-reward-id');
                $id.html($('#xpChoices' + $reward.find('.xp-reward-type').val()).html()).val($id.data('selected') || '');
                if ($id.val() === null) $id.val('');
                $id.data('selected', '');
            }
            $('.xp-reward').each(function() {
                fillChoices($(this));
            });
            $('.xp-levels').on('click', '.xp-add-reward', function(e) {
                e.preventDefault();
                var $rewards = $(this).siblings('.xp-rewards');
                var $reward = $($.trim($('#xpRewardRow').html().replace(/NAME/g, $rewards.data('name')).replace(/INDEX/g, next++)));
                $rewards.append($reward);
                fillChoices($reward);
            }).on('change', '.xp-reward-type', function() {
                fillChoices($(this).closest('.xp-reward'));
            }).on('click', '.xp-remove-reward', function(e) {
                e.preventDefault();
                $(this).closest('.xp-reward').remove();
            });

            $('.xp-rows').on('click', '.xp-remove', function(e) {
                e.preventDefault();
                var $row = $(this).closest('.xp-row');
                var $level = $row.closest('.xp-level');
                ($level.length ? $level : $row).remove();
            });
        });
    </script>
@endsection
