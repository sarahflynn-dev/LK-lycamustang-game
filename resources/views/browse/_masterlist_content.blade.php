<div>
    {!! Form::open(['method' => 'GET']) !!}
    <div class="form-inline justify-content-end">
        <div class="form-group mr-3 mb-3">
            {!! Form::label('name', 'Mustang Name/Code: ', ['class' => 'mr-2']) !!}
            {!! Form::text('name', Request::get('name'), ['class' => 'form-control']) !!}
        </div>
        <div class="form-group mb-3 mr-1">
            {!! Form::select('rarity_id', $rarities, Request::get('rarity_id'), ['class' => 'form-control mr-2']) !!}
        </div>
        <div class="form-group mb-3">
            {!! Form::select('species_id', $specieses, Request::get('species_id'), ['class' => 'form-control']) !!}
        </div>
    </div>
    <div class="text-right mb-3"><a href="#advancedSearch" class="btn btn-sm btn-outline-info" data-toggle="collapse">Show Advanced Search Options <i class="fas fa-caret-down"></i></a></div>
    <div class="card bg-light mb-3 collapse" id="advancedSearch">
        <div class="card-body masterlist-advanced-search">
            @if (!$isGeno)
                <div class="masterlist-search-field">
                    {!! Form::label('mustang_category_id', 'Category: ') !!}
                    {!! Form::select('mustang_category_id', $categories, Request::get('mustang_category_id'), ['class' => 'form-control mr-2', 'style' => 'width: 250px']) !!}
                </div>
                <div class="masterlist-search-field">
                    {!! Form::label('subtype_id', 'Build: ') !!}
                    {!! Form::select('subtype_id', $subtypes, Request::get('subtype_id'), ['class' => 'form-control mr-2', 'style' => 'width: 250px']) !!}
                </div>
                <hr />
            @endif
            <div class="masterlist-search-field">
                {!! Form::label('owner', 'Owner Username: ') !!}
                {!! Form::select('owner', $userOptions, Request::get('owner'), ['class' => 'form-control mr-2 userselectize', 'style' => 'width: 250px', 'placeholder' => 'Select a User']) !!}
            </div>
            <div class="masterlist-search-field">
                {!! Form::label('artist', 'Artist: ') !!}
                {!! Form::select('artist', $userOptions, Request::get('artist'), ['class' => 'form-control mr-2 userselectize', 'style' => 'width: 250px', 'placeholder' => 'Select a User']) !!}
            </div>
            <div class="masterlist-search-field">
                {!! Form::label('designer', 'Designer: ') !!}
                {!! Form::select('designer', $userOptions, Request::get('designer'), ['class' => 'form-control mr-2 userselectize', 'style' => 'width: 250px', 'placeholder' => 'Select a User']) !!}
            </div>
            <hr />
            <div class="masterlist-search-field">
                {!! Form::label('owner_url', 'Owner URL / Username: ') !!} {!! add_help('Example: https://deviantart.com/username OR username') !!}
                {!! Form::text('owner_url', Request::get('owner_url'), ['class' => 'form-control mr-2', 'style' => 'width: 250px', 'placeholder' => 'Type a Username']) !!}
            </div>
            <div class="masterlist-search-field">
                {!! Form::label('artist_url', 'Artist URL / Username: ') !!} {!! add_help('Example: https://deviantart.com/username OR username') !!}
                {!! Form::text('artist_url', Request::get('artist_url'), ['class' => 'form-control mr-2', 'style' => 'width: 250px', 'placeholder' => 'Type a Username']) !!}
            </div>
            <div class="masterlist-search-field">
                {!! Form::label('designer_url', 'Designer URL / Username: ') !!} {!! add_help('Example: https://deviantart.com/username OR username') !!}
                {!! Form::text('designer_url', Request::get('designer_url'), ['class' => 'form-control mr-2', 'style' => 'width: 250px', 'placeholder' => 'Type a Username']) !!}
            </div>
            <hr />
            <div class="masterlist-search-field">
                {!! Form::label('sale_value_min', 'Resale Minimum ($): ') !!}
                {!! Form::text('sale_value_min', Request::get('sale_value_min'), ['class' => 'form-control mr-2', 'style' => 'width: 250px']) !!}
            </div>
            <div class="masterlist-search-field">
                {!! Form::label('sale_value_max', 'Resale Maximum ($): ') !!}
                {!! Form::text('sale_value_max', Request::get('sale_value_max'), ['class' => 'form-control mr-2', 'style' => 'width: 250px']) !!}
            </div>
            @if (!$isGeno)
                <div class="masterlist-search-field">
                    {!! Form::label('is_gift_art_allowed', 'Gift Art Status: ') !!}
                    {!! Form::select('is_gift_art_allowed', [0 => 'Any', 2 => 'Ask First', 1 => 'Yes', 3 => 'Yes OR Ask First'], Request::get('is_gift_art_allowed'), ['class' => 'form-control', 'style' => 'width: 250px']) !!}
                </div>
                <div class="masterlist-search-field">
                    {!! Form::label('is_gift_writing_allowed', 'Gift Writing Status: ') !!}
                    {!! Form::select('is_gift_writing_allowed', [0 => 'Any', 2 => 'Ask First', 1 => 'Yes', 3 => 'Yes OR Ask First'], Request::get('is_gift_writing_allowed'), ['class' => 'form-control', 'style' => 'width: 250px']) !!}
                </div>
            @endif
            <br />
            {{-- Setting the width and height on the toggles as they don't seem to calculate correctly if the div is collapsed. --}}
            <div class="masterlist-search-field">
                {!! Form::checkbox('is_trading', 1, Request::get('is_trading'), ['class' => 'form-check-input', 'data-toggle' => 'toggle', 'data-on' => 'Open For Trade', 'data-off' => 'Any Trading Status', 'data-width' => '200', 'data-height' => '46']) !!}
            </div>
            <div class="masterlist-search-field">
                {!! Form::checkbox('is_sellable', 1, Request::get('is_sellable'), ['class' => 'form-check-input', 'data-toggle' => 'toggle', 'data-on' => 'Can Be Sold', 'data-off' => 'Any Sellable Status', 'data-width' => '204', 'data-height' => '46']) !!}
            </div>
            <div class="masterlist-search-field">
                {!! Form::checkbox('is_tradeable', 1, Request::get('is_tradeable'), ['class' => 'form-check-input', 'data-toggle' => 'toggle', 'data-on' => 'Can Be Traded', 'data-off' => 'Any Tradeable Status', 'data-width' => '220', 'data-height' => '46']) !!}
            </div>
            <div class="masterlist-search-field">
                {!! Form::checkbox('is_giftable', 1, Request::get('is_giftable'), ['class' => 'form-check-input', 'data-toggle' => 'toggle', 'data-on' => 'Can Be Gifted', 'data-off' => 'Any Giftable Status', 'data-width' => '202', 'data-height' => '46']) !!}
            </div>
            <hr />
            <a href="#" class="float-right btn btn-sm btn-outline-primary add-feature-button">Add Trait</a>
            {!! Form::label('Has Traits: ') !!} {!! add_help('This will narrow the search to mustangs that have ALL of the selected traits at the same time.') !!}
            <div id="featureBody" class="row w-100">
                @if (Request::get('feature_id'))
                    @foreach (Request::get('feature_id') as $featureId)
                        <div class="feature-block col-md-4 col-sm-6 mt-3 p-1">
                            <div class="card">
                                <div class="card-body d-flex">
                                    {!! Form::select('feature_id[]', $features, $featureId, ['class' => 'form-control feature-select selectize', 'placeholder' => 'Select Trait']) !!}
                                    <a href="#" class="btn feature-remove ml-2"><i class="fas fa-times"></i></a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>
            <hr />
            <div class="masterlist-search-field">
                {!! Form::checkbox('search_images', 1, Request::get('search_images'), ['class' => 'form-check-input mr-3', 'data-toggle' => 'toggle']) !!}
                <span class="ml-2">Include all mustang images in search {!! add_help(
                    'Each mustang can have multiple images for each updated version of the mustang, which captures the traits on that mustang at that point in time. By default the search will only search on the most up-to-date image, but this option will retrieve mustangs that match the criteria on older images - you may get results that are outdated.',
                ) !!}</span>
            </div>

        </div>

    </div>
    <div class="form-inline justify-content-end mb-3">
        <div class="form-group mr-3">
            {!! Form::label('sort', 'Sort: ', ['class' => 'mr-2']) !!}
            @if (!$isGeno)
                {!! Form::select(
                    'sort',
                    ['number_desc' => 'Number Descending', 'number_asc' => 'Number Ascending', 'id_desc' => 'Newest First', 'id_asc' => 'Oldest First', 'sale_value_desc' => 'Highest Sale Value', 'sale_value_asc' => 'Lowest Sale Value'],
                    Request::get('sort'),
                    ['class' => 'form-control'],
                ) !!}
            @else
                {!! Form::select('sort', ['id_desc' => 'Newest First', 'id_asc' => 'Oldest First', 'sale_value_desc' => 'Highest Sale Value', 'sale_value_asc' => 'Lowest Sale Value'], Request::get('sort'), ['class' => 'form-control']) !!}
            @endif
        </div>
        {!! Form::submit('Search', ['class' => 'btn btn-primary']) !!}
    </div>
    {!! Form::close() !!}
</div>
<div class="hide" id="featureContent">
    <div class="feature-block col-md-4 col-sm-6 mt-3 p-1">
        <div class="card">
            <div class="card-body d-flex">
                {!! Form::select('feature_id[]', $features, null, ['class' => 'form-control feature-select selectize', 'placeholder' => 'Select Trait']) !!}
                <a href="#" class="btn feature-remove ml-2"><i class="fas fa-times"></i></a>
            </div>
        </div>
    </div>
</div>
<div class="text-right mb-3">
    <div class="btn-group">
        <button type="button" class="btn btn-secondary active grid-view-button" data-toggle="tooltip" title="Grid View" alt="Grid View"><i class="fas fa-th"></i></button>
        <button type="button" class="btn btn-secondary list-view-button" data-toggle="tooltip" title="List View" alt="List View"><i class="fas fa-bars"></i></button>
    </div>
</div>

{!! $mustangs->render() !!}
<div id="gridView" class="hide">
    @foreach ($mustangs->chunk(4) as $chunk)
        <div class="row">
            @foreach ($chunk as $mustang)
                @if ($mustang->is_geno)
                    {{-- Genos have no image: their info card instead --}}
                    <div class="col-lg-4 col-md-6 mb-3 d-flex">
                        @include('mustang.geno._info_card', ['geno' => $mustang, 'iconLabels' => true])
                    </div>
                    @continue
                @endif
                <div class="col-md-3 col-6 text-center">
                    <div>
                        <a href="{{ $mustang->url }}"><img src="{{ $mustang->image->thumbnailUrl }}" class="img-thumbnail mustang-thumb" {!! $mustang->backdrop !!} alt="Thumbnail for {{ $mustang->fullName }}" /></a>
                    </div>
                    <div class="mt-1">
                        <a href="{{ $mustang->url }}" class="h5 mb-0">
                            @if (!$mustang->is_visible)
                                <i class="fas fa-eye-slash"></i>
                            @endif {{ Illuminate\Support\Str::limit($mustang->fullName, 20, $end = '...') }}
                        </a>
                    </div>
                    <div class="small">
                        {!! $mustang->image->species_id ? $mustang->image->species->displayName : 'No Species' !!} ・ {!! $mustang->image->rarity_id ? $mustang->image->rarity->displayName : 'No Rarity' !!} ・ {!! $mustang->displayOwner !!}
                    </div>
                </div>
            @endforeach
        </div>
    @endforeach
</div>
<div id="listView" class="hide">
    <table class="table table-sm {{ empty($genoList) ? '' : 'geno-list' }}">
        <thead>
            <tr>
                <th>Owner</th>
                <th>{{ empty($genoList) ? 'Name' : 'ID' }}</th>
                {{-- The Geno masterlist shows the phenotype and genotype instead of rarity and species --}}
                @if (!empty($genoList))
                    <th>Phenotype</th>
                    <th>Genotype</th>
                @else
                    <th>Rarity</th>
                    <th>Species</th>
                @endif
                <th>Created</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($mustangs as $mustang)
                <tr>
                    <td>{!! $mustang->displayOwner !!}</td>
                    <td class="{{ empty($genoList) ? '' : 'text-nowrap' }}">
                        @if (!$mustang->is_visible)
                            <i class="fas fa-eye-slash"></i>
                        @endif {!! $mustang->displayName !!}
                    </td>
                    @if (!empty($genoList))
                        @foreach (['Phenotype' => $mustang->phenotype, 'Genotype' => $mustang->genotype] as $label => $value)
                            {{-- The label only shows on phones, where the table's header is hidden --}}
                            <td class="geno-list-text" data-label="{{ $label }}">
                                @if ($value)
                                    {{ $value }}
                                @else
                                    <span class="text-muted">Unknown</span>
                                @endif
                            </td>
                        @endforeach
                    @else
                        <td>{!! $mustang->image->rarity_id ? $mustang->image->rarity->displayName : 'None' !!}</td>
                        <td>{!! $mustang->image->species_id ? $mustang->image->species->displayName : 'None' !!}</td>
                    @endif
                    <td class="small text-muted align-middle">{!! format_date($mustang->created_at) !!}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
{!! $mustangs->render() !!}

<div class="text-center mt-4 small text-muted">{{ $mustangs->total() }} result{{ $mustangs->total() == 1 ? '' : 's' }} found.</div>
