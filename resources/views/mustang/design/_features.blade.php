<div class="card mb-3 design-section" id="section-traits" data-title="Traits">
    <div class="card-header">
        <h2>Traits</h2>
    </div>
    <div class="card-body">
        @include('mustang.design._messages', ['section' => 'traits'])

        @if ($request->status == 'Draft' && $request->user_id == Auth::user()->id)
            <p>Select the traits for the {{ $request->mustang->is_geno ? 'created' : 'updated' }} mustang. @if ($request->mustang->is_geno)
                    Some traits may have been restricted for you - you cannot change them.
                @endif Staff may correct these during approval. If in doubt, please ask them beforehand to make sure that your design is acceptable.</p>
            <div class="form-group">
                {!! Form::label('species_id', 'Species') !!}
                @if ($request->mustang->is_geno && $request->mustang->image->species_id)
                    <div class="alert alert-secondary">{!! $request->mustang->image->species->displayName !!}</div>
                @else
                    {!! Form::select('species_id', $specieses, $request->species_id, ['class' => 'form-control', 'id' => 'species']) !!}
                @endif

            </div>

            <div class="form-group">
                {!! Form::label('subtype_id', 'Build') !!}
                @if ($request->mustang->is_geno && $request->mustang->image->subtype_id)
                    <div class="alert alert-secondary">{!! $request->mustang->image->subtype->displayName !!}</div>
                @else
                    <div id="subtypes">
                        {!! Form::select('subtype_id', $subtypes, $request->subtype_id, ['class' => 'form-control', 'id' => 'subtype']) !!}
                    </div>
                @endif

            </div>

            <div class="form-group">
                {!! Form::label('height', 'Height (Optional)') !!} {!! add_help('In hands. The number after the dot is inches, so 15.3hh is followed by 16.0hh. Only staff can change this once the request is approved.') !!}
                {!! Form::select('height', App\Models\Mustang\Mustang::heights(), $request->height, ['class' => 'form-control', 'placeholder' => 'Select Height']) !!}
            </div>

            <div class="form-group">
                {!! Form::label('Traits') !!}
                <div><a href="#" class="btn btn-primary mb-2" id="add-feature">Add Trait</a></div>
                <div id="featureList">
                    {{-- Add in the compulsory traits for Genos --}}
                    @if ($request->mustang->is_geno && $request->mustang->image->features)
                        @foreach ($request->mustang->image->features as $feature)
                            <div class="mb-2 d-flex align-items-center">
                                {!! Form::text('', $feature->name, ['class' => 'form-control mr-2', 'disabled']) !!}
                                {!! Form::text('', $feature->data, ['class' => 'form-control mr-2', 'disabled']) !!}
                                <div>{!! add_help('This trait is required.') !!}</div>
                            </div>
                        @endforeach
                    @endif

                    {{-- Add in the ones that currently exist --}}
                    @if ($request->features)
                        @foreach ($request->features as $feature)
                            <div class="mb-2 d-flex">
                                {!! Form::select('feature_id[]', $features, $feature->feature_id, ['class' => 'form-control mr-2 initial feature-select', 'placeholder' => 'Select Trait']) !!}
                                {!! Form::text('feature_data[]', $feature->data, ['class' => 'form-control mr-2', 'placeholder' => 'Extra Info (Optional)']) !!}
                                <a href="#" class="remove-feature btn btn-danger mb-2">×</a>
                            </div>
                        @endforeach
                    @endif
                </div>
                <div class="feature-row hide mb-2">
                    {!! Form::select('feature_id[]', $features, null, ['class' => 'form-control mr-2 feature-select', 'placeholder' => 'Select Trait']) !!}
                    {!! Form::text('feature_data[]', null, ['class' => 'form-control mr-2', 'placeholder' => 'Extra Info (Optional)']) !!}
                    <a href="#" class="remove-feature btn btn-danger mb-2">×</a>
                </div>
            </div>
            <div class="text-right">
                {!! Form::button('Save', ['type' => 'submit', 'class' => 'btn btn-primary', 'name' => 'section', 'value' => 'traits']) !!}
            </div>
        @else
            <div class="mb-1">
                <div class="row">
                    <div class="col-md-2 col-4">
                        <h5>Species</h5>
                    </div>
                    <div class="col-md-10 col-8">{!! $request->species ? $request->species->displayName : 'None Selected' !!}</div>
                </div>
                @if ($request->subtype_id)
                    <div class="row">
                        <div class="col-md-2 col-4">
                            <h5>Build</h5>
                        </div>
                        <div class="col-md-10 col-8">
                            @if ($request->mustang->is_geno && $request->mustang->image->subtype_id)
                                {!! $request->mustang->image->subtype->displayName !!}
                            @else
                                {!! $request->subtype_id ? $request->subtype->displayName : 'None Selected' !!}
                            @endif
                        </div>
                    </div>
                @endif
                @if ($request->height)
                    <div class="row">
                        <div class="col-md-2 col-4">
                            <h5>Height</h5>
                        </div>
                        <div class="col-md-10 col-8">{{ $request->height }}hh</div>
                    </div>
                @endif
            </div>
            <h5>Traits</h5>
            <div>
                @if ($request->mustang && $request->mustang->is_geno && $request->mustang->image->features)
                    @foreach ($request->mustang->image->features as $feature)
                        <div>
                            @if ($feature->feature->feature_category_id)
                                <strong>{!! $feature->feature->category->displayName !!}:</strong>
                                @endif {!! $feature->feature->displayName !!} @if ($feature->data)
                                    ({{ $feature->data }})
                                @endif <span class="text-danger">*Required</span>
                        </div>
                    @endforeach
                @endif
                @foreach ($request->features as $feature)
                    <div>
                        @if ($feature->feature->feature_category_id)
                            <strong>{!! $feature->feature->category->displayName !!}:</strong>
                            @endif {!! $feature->feature->displayName !!} @if ($feature->data)
                                ({{ $feature->data }})
                            @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
