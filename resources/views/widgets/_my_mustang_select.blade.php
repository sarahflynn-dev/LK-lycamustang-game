<h3>Your Mustangs <a class="small mustangs-collapse-toggle collapse-toggle" href="#userMustangs" data-toggle="collapse">Show</a></h3>
<div class="card mb-3 collapse show" id="userMustangs">
    <div class="card-body">
        <div class="text-right mb-3">
            <div class="d-inline-block">
                {!! Form::label('mustang_category_id', 'Filter:', ['class' => 'mr-2']) !!}
                <select class="form-control d-inline-block w-auto" id="userMustangCategory">
                    <option value="all">All Categories</option>
                    <option value="selected">Selected Mustangs</option>
                    <option disabled>&#9472;&#9472;&#9472;&#9472;&#9472;&#9472;&#9472;&#9472;&#9472;&#9472;</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="d-inline-block">
                {!! Form::label('mustang_category_id', 'Action:', ['class' => 'ml-2 mr-2']) !!}
                <a href="#" class="btn btn-primary mustangs-select-all">Select All Visible</a>
                <a href="#" class="btn btn-primary mustangs-clear-selection">Clear Visible Selection</a>
            </div>
        </div>
        <div class="user-mustangs">
            <div class="row">
                @foreach ($mustangs as $mustang)
                    <div class="col-lg-2 col-sm-3 col-6 mb-3 user-mustang category-all category-{{ $mustang->mustang_category_id ?: 0 }} {{ isset($selected) && in_array($mustang->id, $selected) ? 'category-selected' : '' }} {{ (isset($selected) && in_array($mustang->id, $selected)) || $mustang->isAvailable ? '' : 'select-disabled' }}"
                        data-id="{{ $mustang->id }}">
                        <div class="text-center mustang-item {{ (isset($selected) && in_array($mustang->id, $selected)) || $mustang->isAvailable ? '' : 'disabled' }}"
                            @if (!(isset($selected) && in_array($mustang->id, $selected)) && !$mustang->isAvailable) data-toggle="tooltip" title="{{ $mustang->trade_id ? 'This mustang is in a trade.' : 'This mustang has an active design update.' }}" @endif>
                            <div class="mb-1">
                                <a class="mustang-stack"><img src="{{ $mustang->image->thumbnailUrl }}" class="img-thumbnail mustang-thumb" alt="Thumbnail for {{ $mustang->fullName }}" /></a>
                            </div>
                            <div>
                                <a class="mustang-stack mustang-stack-name">{{ $mustang->slug }}</a>
                                {!! Form::checkbox(isset($fieldName) && $fieldName ? $fieldName : 'mustang_id[]', $mustang->id, isset($selected) && in_array($mustang->id, $selected) ? true : false, ['class' => 'mustang-checkbox hide']) !!}
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
