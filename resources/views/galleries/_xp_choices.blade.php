{{-- The XP questions for one mustang or handler. They're sent as lists in the same order as the characters,
     so they're only ever hidden, never left out or disabled. $chosen has option ids by field id. --}}
@if (!empty($xpForm['canEdit']))
    <div class="xp-choices {{ empty($show) ? 'hide' : '' }}">
        @foreach ($xpForm['fields']->where('isShared', false) as $field)
            <label class="xp-choice">
                <span>{{ $field->name }}</span>
                <select name="{{ $type }}_xp[{{ $field->id }}][]" class="form-control form-control-sm xp-select">
                    <option value="" data-xp="0">Select</option>
                    @foreach ($field->options as $option)
                        @include('galleries._xp_option', ['selected' => $chosen[$field->id] ?? null])
                    @endforeach
                </select>
            </label>
        @endforeach
    </div>
@endif
