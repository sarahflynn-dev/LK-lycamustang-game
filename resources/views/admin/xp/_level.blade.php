{{-- A level, with its rewards under it. The lists of what can be picked are filled in from one copy at the end of the page. --}}
<div class="xp-level">
    @include('admin.xp._row', ['name' => 'levels', 'sortable' => false])
    <div class="xp-rewards" data-name="levels[{{ $index }}][rewards]">
        @foreach ((array) ($row['rewards'] ?? []) as $reward)
            @include('admin.xp._reward', ['name' => 'levels[' . $index . '][rewards]', 'rewardIndex' => $loop->index, 'reward' => $reward])
        @endforeach
    </div>
    <a href="#" class="small xp-add-reward"><i class="fas fa-plus"></i> Add Reward</a>
</div>
