{{-- A Geno's info card, with no image: on its page ($withTabs: Info, Lineage and the staff gear), the Geno masterlist and My Genos --}}
@php
    $withTabs = $withTabs ?? false;
    // Icons in place of the Phenotype / Genotype / Build labels (My Genos)
    $iconLabels = $iconLabels ?? false;
    $labelIcons = ['Phenotype' => 'fa-pencil-alt', 'Genotype' => 'fa-dna', 'Build' => 'fa-horse'];
    // The sex shows as a symbol at the start of the header: mars for a Stallion, the female symbol for a Mare
    $sexIcon = ['Stallion' => 'hgi-mars', 'Mare' => 'hgi-female-symbol'][$geno->sex] ?? null;
    // The brackets hold the temperament (and the sex only if it has no symbol)
    $genoTraits = trim($geno->temperament . ($sexIcon ? '' : ' ' . $geno->sex));
    $editsLeft = $geno->genoEditsLeft;
    $tabId = 'geno-' . $geno->id;
    $editsPill = '<span class="badge badge-pill geno-edits ' . ($editsLeft ? 'badge-success' : 'badge-secondary') . '" title="Edits left: how many more times this Geno can be changed"><i class="geno-edits-icon" aria-hidden="true"></i><span class="sr-only">Edits left:</span><span class="geno-edits-count">' . $editsLeft . '/' . \App\Models\Mustang\Mustang::GENO_EDITS . '</span></span>';
    // The owner can re-roll a Geno with no lineage, or with two parents
    $rerollType = $geno->rerollType(Auth::user());
@endphp
<div class="card mustang-bio geno-card {{ $iconLabels ? 'geno-card-compact' : '' }} w-100">
    <div class="card-header">
        {{-- The sex symbol, then the ID and traits, with the edits left in the right corner --}}
        <div class="mustang-bio-title geno-title">
            @if ($sexIcon)
                <i class="hgi hgi-stroke hgi-rounded {{ $sexIcon }} geno-sex-icon" title="{{ $geno->sex }}" role="img" aria-label="{{ $geno->sex }}"></i>
            @endif
            <span class="geno-title-text">
                @if (!$geno->is_visible)
                    <i class="fas fa-eye-slash" title="Hidden"></i>
                @endif
                @if ($withTabs)
                    <span class="mustang-bio-name">{{ $geno->fullName }}</span>
                @else
                    <a href="{{ $geno->url }}" class="mustang-bio-name">{{ $geno->fullName }}</a>
                @endif
                @if ($genoTraits)
                    <span class="mustang-bio-traits">({{ $genoTraits }})</span>
                @endif
            </span>
            {{-- My Genos and the Geno masterlist: the Edits pill is up here, rather than in the card's body --}}
            @if ($iconLabels)
                {!! $editsPill !!}
                @includeWhen($rerollType, 'mustang.geno._reroll_button')
            @endif
        </div>
        @if ($withTabs)
            <hr class="mustang-bio-rule" />
            <ul class="nav nav-tabs card-header-tabs">
                <li class="nav-item">
                    <a class="nav-link active" data-toggle="tab" href="#info-{{ $tabId }}" role="tab">Info</a>
                </li>
                @if ($geno->lineageRestriction < 2)
                    <li class="nav-item">
                        <a class="nav-link" data-toggle="tab" href="#lineage-{{ $tabId }}" role="tab">Lineage</a>
                    </li>
                @endif
                @if (Auth::check() && Auth::user()->hasPower('manage_mustangs'))
                    <li class="nav-item">
                        <a class="nav-link" data-toggle="tab" href="#settings-{{ $tabId }}" role="tab"><i class="fas fa-cog"></i></a>
                    </li>
                @endif
            </ul>
        @endif
    </div>
    <div class="card-body {{ $withTabs ? 'tab-content' : '' }}">
        <div class="{{ $withTabs ? 'tab-pane fade show active' : '' }}" id="info-{{ $tabId }}">
            @if (!$iconLabels)
                <div class="mb-2 d-flex" style="gap: 6px;">
                    {!! $editsPill !!}
                    @includeWhen($rerollType, 'mustang.geno._reroll_button')
                </div>
            @endif
            @foreach (['Phenotype' => $geno->phenotype, 'Genotype' => $geno->genotype, 'Build' => $geno->image?->subtype?->name] as $label => $value)
                <div class="row no-gutters">
                    @if ($iconLabels)
                        <div class="col-auto geno-icon-label" title="{{ $label }}">
                            <i class="fa-solid {{ $labelIcons[$label] }}" aria-hidden="true"></i><span class="sr-only">{{ $label }}</span>
                        </div>
                    @else
                        <div class="col-4">
                            <h5>{{ $label }}</h5>
                        </div>
                    @endif
                    <div class="{{ $iconLabels ? 'col' : 'col-8' }} pl-1">
                        @if ($value)
                            {{ $value }}
                        @else
                            <span class="text-muted">Unknown</span>
                        @endif
                    </div>
                </div>
            @endforeach
            {{-- My Genos and the Geno masterlist: only the owner, centred at the bottom --}}
            <div class="info-pills {{ $iconLabels ? 'justify-content-center' : '' }}">
                <div class="info-pill owner-pill">{!! $geno->displayOwner !!}</div>
                @if (!$iconLabels)
                <div class="info-pill image-dates">
                    <span title="Created"><i class="fas fa-upload" aria-hidden="true"></i><span class="sr-only">Created</span></span> {!! pretty_date($geno->created_at) !!}
                    &middot;
                    <span title="Edited"><i class="fas fa-pen" aria-hidden="true"></i><span class="sr-only">Edited</span></span> {!! pretty_date($geno->updated_at) !!}
                </div>
                @endif
            </div>
        </div>
        @if ($withTabs)
            @if ($geno->lineageRestriction < 2)
                <div class="tab-pane fade" id="lineage-{{ $tabId }}">
                    @include('mustang._tab_lineage', ['mustang' => $geno])
                </div>
            @endif
            @if (Auth::check() && Auth::user()->hasPower('manage_mustangs'))
                <div class="tab-pane fade" id="settings-{{ $tabId }}">
                    {!! Form::open(['url' => 'admin/geno/' . $geno->id . '/settings', 'class' => 'd-flex align-items-center']) !!}
                    {!! Form::checkbox('is_visible', 1, $geno->is_visible, ['class' => 'form-check-input', 'data-toggle' => 'toggle', 'data-size' => 'small']) !!}
                    <div class="ml-2 mr-auto">
                        {!! Form::label('is_visible', 'Is Visible', ['class' => 'mb-0']) !!} {!! add_help('Turn this off to hide the Geno from everyone without the Manage Masterlist power, including its owner.') !!}
                    </div>
                    {!! Form::submit('Save', ['class' => 'btn btn-primary btn-sm']) !!}
                    {!! Form::close() !!}
                    <hr class="my-2" />
                    <h5 class="mb-1">Description <span class="small text-muted">(only staff can see this)</span></h5>
                    @if ($geno->parsed_description)
                        <div class="parsed-text descriptioneditingparse">{!! $geno->parsed_description !!}</div>
                    @else
                        <div class="parsed-text descriptioneditingparse"><span class="text-muted">No description given.</span></div>
                    @endif
                    <hr class="my-2" />
                    <div class="d-flex flex-wrap" style="gap: 6px;">
                        <a href="{{ url('admin/geno/' . $geno->id . '/edit') }}" class="btn btn-outline-info btn-sm"><i class="fas fa-pen"></i> Edit Geno</a>
                        <a href="#" class="btn btn-outline-info btn-sm edit-description" data-id="{{ $geno->id }}"><i class="fas fa-cog"></i> Edit Description</a>
                        <a href="#" class="btn btn-outline-danger btn-sm delete-mustang ml-auto" data-id="{{ $geno->id }}">Delete</a>
                    </div>
                </div>
            @endif
        @endif
    </div>
</div>
