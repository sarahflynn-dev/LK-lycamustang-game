{{--
    Home & faction form (World Expansion), for a user, mustang or handler.
    $model: the record. $url: where to post. $asStaff: whether the viewer is changing it as staff.
--}}
@php
    $type = $model->worldType();
    $noun = ['user' => 'your', 'character' => 'this mustang\'s', 'handler' => 'this handler\'s'][$type];
    $editHome = $model->hasOwnHome && ($asStaff || $model->ownerSetsHome);
    $editFaction = $model->hasOwnFaction && ($asStaff || $model->ownerSetsFaction);
    $homeOptions = $factionOptions = [];
    if ($editHome) {
        $homeOptions = \App\Models\WorldExpansion\Location::where('is_' . $type . '_home', 1)
            ->when(!$asStaff, fn($q) => $q->where('is_active', 1))
            ->with('type', 'parent')->get()->sortBy('name')->pluck('styleParent', 'id')->all();
        if ($model->home && !isset($homeOptions[$model->home_id])) {
            $homeOptions[$model->home_id] = $model->home->styleParent;
        }
    }
    if ($editFaction) {
        $factionOptions = \App\Models\WorldExpansion\Faction::where('is_' . $type . '_faction', 1)
            ->when(!$asStaff, fn($q) => $q->where('is_active', 1))
            ->with('type')->get()->sortBy('name')->pluck('style', 'id')->all();
        if ($model->faction && !isset($factionOptions[$model->faction_id])) {
            $factionOptions[$model->faction_id] = $model->faction->style;
        }
    }
    $lockedHome = !$asStaff && !$model->canChangeLocation;
    $lockedFaction = !$asStaff && !$model->canChangeFaction;
@endphp

@if ($model->homeSetting || $model->factionSetting)
    <div class="card p-3 mb-2">
        <h3>Home &amp; Faction</h3>
        @if (!$editHome && !$editFaction)
            @if ($model->homeSetting)
                <p class="mb-1"><strong>Home:</strong> {!! $model->location ?? 'None' !!}</p>
            @endif
            @if ($model->factionSetting)
                <p class="mb-1"><strong>Faction:</strong> {!! $model->currentFaction ?? 'None' !!}</p>
            @endif
            <p class="text-muted mb-0">
                @if ($type != 'user' && ($model->homeSetting == 1 || $model->factionSetting == 1))
                    This follows the owner's home and faction.
                @else
                    Only staff can change this.
                @endif
            </p>
        @else
            {!! Form::open(['url' => $url]) !!}
            <div class="row">
                @if ($model->homeSetting)
                    <div class="form-group col-md-6">
                        {!! Form::label('home', 'Home') !!}
                        @if ($editHome)
                            {!! Form::select('home', [0 => 'None'] + $homeOptions, $model->home_id ?? 0, ['class' => 'form-control', 'disabled' => $lockedHome ? 'disabled' : null]) !!}
                            @if ($lockedHome)
                                <small class="text-muted">You changed {{ $noun }} home recently and can't change it again yet.</small>
                            @endif
                        @else
                            <div>{!! $model->location ?? 'None' !!}</div>
                        @endif
                    </div>
                @endif
                @if ($model->factionSetting)
                    <div class="form-group col-md-6">
                        {!! Form::label('faction', 'Faction') !!}
                        @if ($editFaction)
                            {!! Form::select('faction', [0 => 'None'] + $factionOptions, $model->faction_id ?? 0, ['class' => 'form-control', 'disabled' => $lockedFaction ? 'disabled' : null]) !!}
                            @if ($lockedFaction)
                                <small class="text-muted">You changed {{ $noun }} faction recently and can't change it again yet.</small>
                            @elseif ($model->faction_id)
                                <small class="text-muted">Leaving a faction gives up any rank or standing in it.</small>
                            @endif
                        @else
                            <div>{!! $model->currentFaction ?? 'None' !!}</div>
                        @endif
                    </div>
                @endif
            </div>
            @if (!($editHome && $lockedHome || !$editHome) || !($editFaction && $lockedFaction || !$editFaction))
                <div class="text-right">
                    {!! Form::submit('Save', ['class' => 'btn btn-primary']) !!}
                </div>
            @endif
            {!! Form::close() !!}
        @endif
    </div>
@endif
