{{-- Image Data --}}
<div class="col-md-5 d-flex">
    <div class="card mustang-bio w-100">
        <div class="card-header">
            @if (!empty($showStats))
                {{-- Name: Registered Name (Temperament Sex) --}}
                @php
                    $bioMustang = $image->mustang;
                    $bioTraits = trim($bioMustang->temperament . ' ' . $bioMustang->sex);
                @endphp
                <div class="mustang-bio-title">
                    @if ($bioMustang->name && !$bioMustang->is_geno)
                        <span class="mustang-bio-name">{{ $bioMustang->name }}:</span>
                    @endif
                    @if ($bioMustang->registered_name)
                        <span class="mustang-bio-name">{{ $bioMustang->registered_name }}</span>
                    @elseif (!$bioMustang->is_geno)
                        <span class="text-muted">Not registered yet</span>
                        @if (Auth::check() && Auth::user()->id == $bioMustang->user_id)
                            <a href="{{ $bioMustang->url . '/approval' }}" class="ml-1">Register</a>
                        @endif
                    @endif
                    @if ($bioTraits)
                        <span class="mustang-bio-traits">({{ $bioTraits }})</span>
                    @endif
                </div>
                <hr class="mustang-bio-rule" />
            @endif
            <ul class="nav nav-tabs card-header-tabs">
                <li class="nav-item">
                    <a class="nav-link active" id="infoTab-{{ $image->id }}" data-toggle="tab" href="#info-{{ $image->id }}" role="tab">Info</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="notesTab-{{ $image->id }}" data-toggle="tab" href="#notes-{{ $image->id }}" role="tab">Notes</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="creditsTab-{{ $image->id }}" data-toggle="tab" href="#credits-{{ $image->id }}" role="tab">Credits</a>
                </li>
                @if (isset($showMention) && $showMention)
                    <li class="nav-item">
                        <a class="nav-link" id="mentionTab-{{ $image->id }}" data-toggle="tab" href="#mention-{{ $image->id }}" role="tab">Mention</a>
                    </li>
                @endif
                @if (Auth::check() && Auth::user()->hasPower('manage_mustangs'))
                    <li class="nav-item">
                        <a class="nav-link" id="settingsTab-{{ $image->id }}" data-toggle="tab" href="#settings-{{ $image->id }}" role="tab"><i class="fas fa-cog"></i></a>
                    </li>
                @endif
            </ul>
        </div>
        <div class="card-body tab-content">
            <div class="text-left mb-1">
                @if ($image->mustang->registration_image_id == $image->id)
                    <div class="badge badge-success">Registration</div>
                @endif
                {{-- Image number hidden from view: <div class="badge badge-primary">Image #{{ $image->id }}</div> --}}
            </div>
            @if (!$image->mustang->is_geno && !$image->is_valid)
                <div class="alert alert-danger">
                    This version of this mustang is outdated, and only noted here for recordkeeping purposes. Do not use as an official reference.
                </div>
            @endif

            {{-- Basic info --}}
            <div class="tab-pane fade show active" id="info-{{ $image->id }}">
                @if (!empty($showStats))
                    @include('mustang._stats_details', ['mustang' => $image->mustang])
                @endif
                {{-- Species is hidden from view. Change false to true to show it again. --}}
                @if (false)
                    <div class="row no-gutters">
                        <div class="col-5">
                            <h5>Species</h5>
                        </div>
                        <div class="col-7 pl-1">{!! $image->species_id ? $image->species->displayName : 'None' !!}</div>
                    </div>
                @endif
                @if ($image->subtype_id)
                    <div class="row no-gutters">
                        <div class="col-5">
                            <h5>Build</h5>
                        </div>
                        <div class="col-7 pl-1">{!! $image->subtype_id ? $image->subtype->displayName : 'None' !!}</div>
                    </div>
                @endif
                @if (!empty($showStats))
                    {{-- The background behind the art (applied by the owner, or by staff in Edit Traits), linked to its item page --}}
                    @php
                        $bgItem = $image->mustang
                            ->background()
                            ->with('stack.item')
                            ->first()?->stack?->item;
                    @endphp
                    <div class="row no-gutters">
                        <div class="col-5">
                            <h5>Background</h5>
                        </div>
                        <div class="col-7 pl-1">
                            @if ($bgItem)
                                <a href="{{ $bgItem->idUrl }}" class="display-item">{{ $bgItem->name }}</a>
                            @else
                                <span class="text-muted">None</span>
                            @endif
                        </div>
                    </div>
                @endif
                {{-- Rarity is hidden from view. Change false to true to show it again. --}}
                @if (false)
                    <div class="row no-gutters">
                        <div class="col-5">
                            <h5>Rarity</h5>
                        </div>
                        <div class="col-7 pl-1">{!! $image->rarity_id ? $image->rarity->displayName : 'None' !!}</div>
                    </div>
                @endif

                {{-- Traits are hidden from view. Change false to true to show them again. --}}
                @if (false)
                    <div class="mb-3">
                        <div>
                            <h5>Traits</h5>
                        </div>
                        @if (config('lorekeeper.extensions.traits_by_category'))
                            <div>
                                @php
                                    $traitgroup = $image
                                        ->features()
                                        ->get()
                                        ->groupBy('feature_category_id');
                                @endphp
                                @if ($image->features()->count())
                                    @foreach ($traitgroup as $key => $group)
                                        <div class="mb-2">
                                            @if ($key)
                                                <strong>{!! $group->first()->feature->category->displayName !!}:</strong>
                                            @else
                                                <strong>Miscellaneous:</strong>
                                            @endif
                                            @foreach ($group as $feature)
                                                <div class="ml-md-2">{!! $feature->feature->displayName !!} @if ($feature->data)
                                                        ({{ $feature->data }})
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    @endforeach
                                @else
                                    <div>No traits listed.</div>
                                @endif
                            </div>
                        @else
                            <div>
                                <?php $features = $image
                                    ->features()
                                    ->with('feature.category')
                                    ->get(); ?>
                                @if ($features->count())
                                    @foreach ($features as $feature)
                                        <div>
                                            @if ($feature->feature->feature_category_id)
                                                <strong>{!! $feature->feature->category->displayName !!}:</strong>
                                                @endif {!! $feature->feature->displayName !!} @if ($feature->data)
                                                    ({{ $feature->data }})
                                                @endif
                                        </div>
                                    @endforeach
                                @else
                                    <div>No traits listed.</div>
                                @endif
                            </div>
                        @endif
                    </div>
                @endif
                <div class="info-pills">
                    @if (!empty($showStats))
                        <div class="info-pill owner-pill">{!! $image->mustang->displayOwner !!}</div>
                    @endif
                    <div class="info-pill image-dates">
                        <span title="Uploaded"><i class="fas fa-upload" aria-hidden="true"></i><span class="sr-only">Uploaded</span></span> {!! pretty_date($image->created_at) !!}
                        &middot;
                        <span title="Edited"><i class="fas fa-pen" aria-hidden="true"></i><span class="sr-only">Edited</span></span> {!! pretty_date($image->updated_at) !!}
                    </div>
                </div>

                @if (Auth::check() && Auth::user()->hasPower('manage_mustangs'))
                    <div class="mt-3">
                        <a href="#" class="btn btn-outline-info btn-sm edit-features" data-id="{{ $image->id }}"><i class="fas fa-cog"></i> Edit Traits</a>
                    </div>
                @endif
            </div>

            {{-- Image notes --}}
            <div class="tab-pane fade" id="notes-{{ $image->id }}">
                @if ($image->parsed_description)
                    <div class="parsed-text imagenoteseditingparse">{!! $image->parsed_description !!}</div>
                @else
                    <div class="imagenoteseditingparse">No additional notes given.</div>
                @endif
                @if (Auth::check() && Auth::user()->hasPower('manage_mustangs'))
                    <div class="mt-3">
                        <a href="#" class="btn btn-outline-info btn-sm edit-notes" data-id="{{ $image->id }}"><i class="fas fa-cog"></i> Edit Notes</a>
                    </div>
                @endif
            </div>

            {{-- Image credits --}}
            <div class="tab-pane fade" id="credits-{{ $image->id }}">

                <div class="row no-gutters mb-2">
                    <div class="col-lg-4 col-4">
                        <h5>Design</h5>
                    </div>
                    <div class="col-lg-8 col-8">
                        @foreach ($image->designers as $designer)
                            <div>{!! $designer->displayLink() !!}</div>
                        @endforeach
                    </div>
                </div>
                <div class="row no-gutters">
                    <div class="col-lg-4 col-4">
                        <h5>Art</h5>
                    </div>
                    <div class="col-lg-8 col-8">
                        @foreach ($image->artists as $artist)
                            <div>{!! $artist->displayLink() !!}</div>
                        @endforeach
                    </div>
                </div>

                @if (Auth::check() && Auth::user()->hasPower('manage_mustangs'))
                    <div class="mt-3">
                        <a href="#" class="btn btn-outline-info btn-sm edit-credits" data-id="{{ $image->id }}"><i class="fas fa-cog"></i> Edit Credits</a>
                    </div>
                @endif
            </div>

            @if (isset($showMention) && $showMention)
                {{-- Mention This tab --}}
                <div class="tab-pane fade" id="mention-{{ $image->id }}">
                    In the rich text editor:
                    <div class="alert alert-secondary">
                        [mustang={{ $mustang->slug }}]
                    </div>
                    @if (!config('lorekeeper.settings.wysiwyg_comments'))
                        In a comment:
                        <div class="alert alert-secondary">
                            [{{ $mustang->fullName }}]({{ $mustang->url }})
                        </div>
                    @endif
                    <hr>
                    <div class="my-2">
                        <strong>For Thumbnails:</strong>
                    </div>
                    In the rich text editor:
                    <div class="alert alert-secondary">
                        [charthumb={{ $mustang->slug }}]
                    </div>
                    @if (!config('lorekeeper.settings.wysiwyg_comments'))
                        In a comment:
                        <div class="alert alert-secondary">
                            [![Thumbnail of {{ $mustang->fullName }}]({{ $mustang->image->thumbnailUrl }})]({{ $mustang->url }})
                        </div>
                    @endif
                </div>
            @endif

            @if (Auth::check() && Auth::user()->hasPower('manage_mustangs'))
                <div class="tab-pane fade" id="settings-{{ $image->id }}">
                    {!! Form::open(['url' => 'admin/mustang/image/' . $image->id . '/settings']) !!}
                    <div class="form-group">
                        {!! Form::checkbox('is_visible', 1, $image->is_visible, ['class' => 'form-check-input', 'data-toggle' => 'toggle']) !!}
                        {!! Form::label('is_visible', 'Is Viewable', ['class' => 'form-check-label ml-3']) !!} {!! add_help('If this is turned off, the image will not be visible by anyone without the Manage Masterlist power.') !!}
                    </div>
                    <div class="form-group">
                        {!! Form::checkbox('is_valid', 1, $image->is_valid, ['class' => 'form-check-input', 'data-toggle' => 'toggle']) !!}
                        {!! Form::label('is_valid', 'Is Valid', ['class' => 'form-check-label ml-3']) !!} {!! add_help('If this is turned off, the image will still be visible, but displayed with a note that the image is not a valid reference.') !!}
                    </div>
                    @if ($image->mustang->registration_image_id == $image->id)
                        <div class="form-group">
                            {!! Form::checkbox('show_background', 1, $image->show_background, ['class' => 'form-check-input', 'data-toggle' => 'toggle']) !!}
                            {!! Form::label('show_background', 'Show Background', ['class' => 'form-check-label ml-3']) !!} {!! add_help('Whether the mustang\'s background shows behind this registration artwork. The owner chose this when registering.') !!}
                        </div>
                    @endif
                    <div class="text-right">
                        {!! Form::submit('Edit', ['class' => 'btn btn-primary']) !!}
                    </div>
                    {!! Form::close() !!}
                    <hr />
                    <div class="text-right">
                        @if ($mustang->mustang_image_id != $image->id && $mustang->registration_image_id != $image->id)
                            <a href="#" class="btn btn-outline-info btn-sm active-image" data-id="{{ $image->id }}">Set Active</a>
                        @endif <a href="#" class="btn btn-outline-info btn-sm reupload-image" data-id="{{ $image->id }}">Reupload Image</a> <a href="#" class="btn btn-outline-danger btn-sm delete-image"
                            data-id="{{ $image->id }}">Delete</a>
                    </div>
                </div>
            @endif
        </div>
    </div>

</div>
