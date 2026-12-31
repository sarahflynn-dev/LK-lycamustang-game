{{-- A list of rewards under a form name. Needs admin.xp._level_templates and _level_js on the page --}}
<div class="xp-levels">
    <div class="xp-rewards ml-0" data-name="{{ $name }}">
        @foreach ((array) $rewards as $reward)
            @include('admin.xp._reward', ['name' => $name, 'rewardIndex' => $loop->index, 'reward' => $reward])
        @endforeach
    </div>
    <a href="#" class="small xp-add-reward"><i class="fas fa-plus"></i> Add Reward</a>
</div>
