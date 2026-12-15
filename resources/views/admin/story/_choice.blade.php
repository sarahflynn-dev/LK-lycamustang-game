{{-- One choice on a page. Posted in the order they're shown. --}}
<div class="card mb-3 choice-row">
    <div class="card-body">
        <input type="hidden" name="choices[{{ $key }}][id]" value="{{ $choice->id }}">
        <div class="d-flex align-items-center story-actions mb-3">
            <a class="fas fa-arrows-alt-v handle" href="#" aria-label="Drag to reorder"></a>
            <input type="text" name="choices[{{ $key }}][text]" value="{{ $choice->text }}" class="form-control choice-text" maxlength="200" placeholder="What the player picks" aria-label="Choice text">
            <button type="button" class="btn btn-danger remove-choice" aria-label="Remove choice"><i class="fas fa-times"></i></button>
        </div>
        <div class="row">
            <div class="col-md-6 form-group">
                <label for="choice-{{ $key }}-target">Goes To</label>
                <select name="choices[{{ $key }}][target]" id="choice-{{ $key }}-target" class="form-control">
                    @foreach ($targets as $group => $options)
                        @if (is_array($options))
                            <optgroup label="{{ $group }}">
                                @foreach ($options as $value => $label)
                                    <option value="{{ $value }}" @selected($value == $choice->target_type . ':' . $choice->target_id)>{{ $label }}</option>
                                @endforeach
                            </optgroup>
                        @else
                            <option value="{{ $group }}">{{ $options }}</option>
                        @endif
                    @endforeach
                </select>
            </div>
            <div class="col-md-4 form-group">
                <label for="choice-{{ $key }}-give">Takes From the Player</label>
                <select name="choices[{{ $key }}][give]" id="choice-{{ $key }}-give" class="choice-give" placeholder="Nothing">
                    <option value="">Nothing</option>
                    @foreach ($assets as $group => $options)
                        <optgroup label="{{ $group }}">
                            @foreach ($options as $value => $label)
                                <option value="{{ $value }}" @selected($choice->give_type && $value == $choice->give_type . ':' . $choice->give_id)>{{ $label }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 form-group">
                <label for="choice-{{ $key }}-quantity">Quantity</label>
                <input type="number" name="choices[{{ $key }}][give_quantity]" id="choice-{{ $key }}-quantity" value="{{ $choice->give_quantity ?? 1 }}" min="1" class="form-control">
            </div>
        </div>
        @if ($storyline->points->count())
            <div class="row">
                @foreach ($storyline->points as $point)
                    <div class="col-6 col-md-3 form-group">
                        <label for="choice-{{ $key }}-point-{{ $point->id }}">{{ $point->name }} +/-</label>
                        <input type="number" name="choices[{{ $key }}][points][{{ $point->id }}]" id="choice-{{ $key }}-point-{{ $point->id }}" value="{{ $choice->points[$point->id] ?? '' }}" placeholder="0"
                            class="form-control">
                    </div>
                @endforeach
            </div>
            <div class="row">
                <div class="col-md-4 mb-2">
                    <select name="choices[{{ $key }}][require_point_id]" class="form-control choice-require" aria-label="Open to">
                        <option value="">Open to everyone</option>
                        @foreach ($storyline->points as $point)
                            <option value="{{ $point->id }}" @selected($choice->require_point_id == $point->id)>Only if {{ $point->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 mb-2 choice-rule">
                    <select name="choices[{{ $key }}][require_operator]" class="form-control" aria-label="Comparison">
                        @foreach (config('lorekeeper.story.operators') as $operator => $label)
                            <option value="{{ $operator }}" @selected($choice->require_operator == $operator)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 mb-2 choice-rule">
                    <input type="number" name="choices[{{ $key }}][require_value]" value="{{ $choice->require_value ?? 0 }}" class="form-control" aria-label="Amount">
                </div>
            </div>
        @else
            <small>Add points to the <a href="{{ $storyline->adminUrl }}">storyline</a> to have choices count toward different routes.</small>
        @endif
    </div>
</div>
