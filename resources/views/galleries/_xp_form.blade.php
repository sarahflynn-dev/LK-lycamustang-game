{{-- The handlers in the piece, then what counts for the whole piece. Goes under the mustangs on the submission form. --}}
@php
    $hasOld = old('_token') !== null;
    $savedChoices = collect($xpForm['saved']['characters'] ?? [])->mapWithKeys(fn($character) => [$character['type'] . $character['id'] => array_map(fn($choice) => $choice['id'], $character['choices'])]);
    $oldChoices = fn($type, $key) => array_map(fn($list) => $list[$key] ?? null, old($type . '_xp') ?? []);
    if ($hasOld) {
        $handlerRows = collect(old('handler_id') ?? [])
            ->filter()
            ->map(fn($id, $key) => [\App\Models\Character\Character::visible(Auth::user())->find($id), $oldChoices('handler', $key)]);
        $addonRows = collect(old('addon_stack') ?? [])
            ->filter()
            ->map(fn($stack, $key) => ['stack' => $stack, 'target' => old('addon_target')[$key] ?? '']);
    } else {
        $handlerRows = $submission->id ? $submission->handlers->map(fn($row) => [$row->character, $savedChoices['handler' . $row->character_id] ?? []]) : collect();
        $slugs = $submission->id ? $submission->mustangs->mapWithKeys(fn($row) => [$row->mustang_id => $row->mustang->slug ?? '']) : collect();
        $addonRows = collect($xpForm['saved']['addons'] ?? [])->map(fn($addon) => ['stack' => $addon['stack_id'], 'target' => $addon['type'] . ':' . ($addon['type'] == 'mustang' ? $slugs[$addon['id']] ?? '' : $addon['id'])]);
    }
@endphp

<h3>Handlers</h3>
<p>Add the handlers included in this piece.</p>
<div id="handlers" class="mb-3">
    @foreach ($handlerRows as [$handler, $chosen])
        @if ($handler)
            @include('galleries._handler_row', ['handler' => $handler, 'chosen' => $chosen])
        @endif
    @endforeach
</div>
<div class="text-right mb-3">
    <a href="#" class="btn btn-outline-info" id="addHandler">Add Handler</a>
</div>

@if ($xpForm['canEdit'])
    {!! Form::hidden('xp_form', 1) !!}
    <h3>Whole Piece</h3>
    <p>These are added to <strong>each</strong> mustang and handler earning XP.</p>
    <div class="xp-choices mb-3">
        @foreach ($xpForm['fields']->where('isShared', true) as $field)
            @php
                $locked = $field->isStaffOnly && !$xpForm['isStaff'];
                $selected = ($locked ? null : old('piece_xp.' . $field->id)) ?? ($xpForm['saved']['shared'][$field->id]['id'] ?? $field->default);
            @endphp
            <label class="xp-choice">
                <span>{{ $field->name }}{{ $field->isStaffOnly ? ' (set by staff)' : '' }}</span>
                <select name="piece_xp[{{ $field->id }}]" class="form-control form-control-sm xp-select xp-shared" {{ $locked ? 'disabled' : '' }}>
                    @foreach ($field->options as $option)
                        @include('galleries._xp_option', ['selected' => $selected])
                    @endforeach
                </select>
            </label>
        @endforeach
    </div>

    <h3>Item Addons</h3>
    @if ($xpForm['stacks']->count())
        <p>Attach up to {{ \App\Services\XpManager::MAX_ADDONS }} items, and choose who each one is used on. They're held until staff review the XP: used up if it's given, and returned if it isn't.</p>
        <div id="xpAddons" data-max="{{ \App\Services\XpManager::MAX_ADDONS }}">
            @foreach ($addonRows as $addon)
                @include('galleries._xp_addon_row', ['addon' => $addon])
            @endforeach
        </div>
        <div class="text-right mb-3">
            <a href="#" class="btn btn-outline-info" id="addAddon">Add Item</a>
        </div>
    @else
        <p class="text-muted">You don't have any gallery addon items.</p>
    @endif
@elseif ($submission->xp)
    <h3>XP</h3>
    <p>{{ $submission->xp->status == 'Pending' ? 'This piece has been accepted, so only staff can change its XP now.' : 'The XP for this piece can\'t be changed anymore.' }}</p>
    @include('galleries._xp_summary', ['submission' => $submission])
@endif
