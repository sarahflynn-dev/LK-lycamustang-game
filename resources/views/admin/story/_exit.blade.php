{{-- One rule for where a route leads. Posted in the order they're shown. --}}
<div class="story-exit d-flex align-items-center story-actions mb-3">
    <a class="fas fa-arrows-alt-v handle" href="#" aria-label="Drag to reorder"></a>
    <div class="row no-gutters flex-grow-1">
        <div class="col-md-3 pr-2 mb-1">
            <select name="exits[{{ $key }}][point_id]" class="form-control exit-point" aria-label="When">
                <option value="">Always</option>
                @foreach ($storyline->points as $point)
                    <option value="{{ $point->id }}" @selected($exit->point_id == $point->id)>If {{ $point->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3 pr-2 mb-1 exit-rule">
            <select name="exits[{{ $key }}][operator]" class="form-control" aria-label="Comparison">
                @foreach (config('lorekeeper.story.operators') as $operator => $label)
                    <option value="{{ $operator }}" @selected($exit->operator == $operator)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 pr-2 mb-1 exit-rule">
            <input type="number" name="exits[{{ $key }}][value]" value="{{ $exit->value ?? 0 }}" class="form-control" aria-label="Amount">
        </div>
        <div class="col-md-4 mb-1">
            <select name="exits[{{ $key }}][target]" class="form-control" aria-label="Goes to">
                <option value="">Go to...</option>
                @foreach ($targets as $group => $options)
                    <optgroup label="{{ $group }}">
                        @foreach ($options as $value => $label)
                            <option value="{{ $value }}" @selected($exit->target_type && $value == $exit->target_type . ':' . $exit->target_id)>{{ $label }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
        </div>
    </div>
    <button type="button" class="btn btn-danger remove-exit" aria-label="Remove rule"><i class="fas fa-times"></i></button>
</div>
