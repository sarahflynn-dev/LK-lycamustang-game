<div class="row no-gutters">
    <div class="col-lg-3 col-5">
        <h5>Owner</h5>
    </div>
    <div class="col-lg-9 col-7">{!! $mustang->displayOwner !!}</div>
</div>
@if (!$mustang->is_geno)
    @foreach (['Name' => $mustang->name, 'Registered Title' => $mustang->registered_name, 'Height' => $mustang->height ? $mustang->height . 'hh' : null] as $label => $value)
        <div class="row no-gutters">
            <div class="col-lg-3 col-5">
                <h5>{{ $label }}</h5>
            </div>
            <div class="col-lg-9 col-7">
                @if ($value)
                    {{ $value }}
                @else
                    @if ($label == 'Registered Title')
                        <span class="text-muted">Not registered yet</span>
                        @if (Auth::check() && Auth::user()->id == $mustang->user_id)
                            <a href="{{ $mustang->url . '/approval' }}" class="ml-1">Register</a>
                        @endif
                    @else
                        <span class="text-muted">Not set yet</span>
                        @if ($label == 'Name' && Auth::check() && (Auth::user()->id == $mustang->user_id || Auth::user()->hasPower('manage_mustangs')))
                            <a href="{{ $mustang->url . '/profile/edit' }}" class="ml-1">Add</a>
                        @endif
                    @endif
                @endif
            </div>
        </div>
    @endforeach
    <div class="row no-gutters">
        <div class="col-lg-3 col-5">
            <h5>Category</h5>
        </div>
        <div class="col-lg-9 col-7">{!! $mustang->category->displayName !!}</div>
    </div>
@endif
@foreach (['Temperament' => $mustang->temperament, 'Breed' => $mustang->breed, 'Sex' => $mustang->sex, 'Genotype' => $mustang->genotype, 'Phenotype' => $mustang->phenotype, 'Anomaly' => $mustang->anomaly] as $label => $value)
    @if ($value)
        <div class="row no-gutters">
            <div class="col-lg-3 col-5">
                <h5>{{ $label }}</h5>
            </div>
            <div class="col-lg-9 col-7">{{ $value }}</div>
        </div>
    @endif
@endforeach
<div class="row no-gutters">
    <div class="col-lg-3 col-5">
        <h5 class="mb-0">Created</h5>
    </div>
    <div class="col-lg-9 col-7">{!! format_date($mustang->created_at) !!}</div>
</div>

<hr />


<h5>
    <i class="text-{{ $mustang->is_giftable ? 'success far fa-circle' : 'danger fas fa-times' }} fa-fw mr-2"></i> {{ $mustang->is_giftable ? 'Can' : 'Cannot' }} be gifted
</h5>
<h5>
    <i class="text-{{ $mustang->is_tradeable ? 'success far fa-circle' : 'danger fas fa-times' }} fa-fw mr-2"></i> {{ $mustang->is_tradeable ? 'Can' : 'Cannot' }} be traded
</h5>
<h5>
    <i class="text-{{ $mustang->is_sellable ? 'success far fa-circle' : 'danger fas fa-times' }} fa-fw mr-2"></i> {{ $mustang->is_sellable ? 'Can' : 'Cannot' }} be sold
</h5>
@if ($mustang->sale_value > 0)
    <div class="row no-gutters">
        <div class="col-lg-3 col-5">
            <h5>Sale Value</h5>
        </div>
        <div class="col-lg-9 col-7 pl-1">
            {{ Config::get('lorekeeper.settings.currency_symbol') }}{{ $mustang->sale_value }}
        </div>
    </div>
@endif
@if ($mustang->transferrable_at && $mustang->transferrable_at->isFuture())
    <div class="row no-gutters">
        <div class="col-lg-3 col-5">
            <h5>Cooldown</h5>
        </div>
        <div class="col-lg-9 col-7 pl-1">Cannot be transferred until {!! format_date($mustang->transferrable_at) !!}</div>
    </div>
@endif
@if (Auth::check() && Auth::user()->hasPower('manage_mustangs'))
    <div class="mt-3">
        <a href="#" class="btn btn-outline-info btn-sm edit-stats" data-{{ $mustang->is_geno ? 'id' : 'slug' }}="{{ $mustang->is_geno ? $mustang->id : $mustang->slug }}"><i class="fas fa-cog"></i> Edit Stats</a>
    </div>
@endif
