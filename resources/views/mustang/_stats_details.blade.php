{{-- A mustang's stats, shown at the top of the Info panel on its page, followed there by Build and Sex.
     Name, registered title, temperament and sex are also in the panel's header, and the owner is in a pill at its foot.
     Category, breed, anomaly and date created are hidden from view. --}}
@foreach (['Genotype' => $mustang->genotype, 'Phenotype' => $mustang->phenotype] as $label => $value)
    @if ($value)
        <div class="row no-gutters">
            <div class="col-5">
                <h5>{{ $label }}</h5>
            </div>
            <div class="col-7 pl-1">{{ $value }}</div>
        </div>
    @endif
@endforeach
@if (!$mustang->is_geno)
    <div class="row no-gutters">
        <div class="col-5">
            <h5>Level</h5>
        </div>
        <div class="col-7 pl-1">@include('widgets._xp_progress', ['character' => $mustang])</div>
    </div>
    <div class="row no-gutters">
        <div class="col-5">
            <h5>Height</h5>
        </div>
        <div class="col-7 pl-1">
            @if ($mustang->height)
                {{ $mustang->height }}hh
            @else
                <span class="text-muted">Not set yet</span>
            @endif
        </div>
    </div>
@endif
{{-- World Expansion: home and faction --}}
@if (!$mustang->is_geno)
    @foreach (['Home' => $mustang->location, 'Faction' => $mustang->currentFaction ? $mustang->currentFaction . ($mustang->factionRank ? ' (' . $mustang->factionRank->displayName . ')' : '') : null] as $label => $value)
        @if ($value)
            <div class="row no-gutters">
                <div class="col-5">
                    <h5>{{ $label }}</h5>
                </div>
                <div class="col-7 pl-1">{!! $value !!}</div>
            </div>
        @endif
    @endforeach
@endif
