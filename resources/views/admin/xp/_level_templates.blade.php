{{-- Blank rows for the level editor, and what each kind of reward can be --}}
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
