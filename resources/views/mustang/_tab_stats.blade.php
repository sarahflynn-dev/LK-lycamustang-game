@if (!$mustang->is_geno)
    <div class="horse-stats mb-3">
        <h5>Training</h5>
        @foreach (\App\Models\Horse\HorseState::STATS as $stat => $name)
            @php $value = $mustang->isGroupHorse ? \App\Models\Horse\HorseState::MAX_STAT : $mustang->horseState->$stat ?? 0; @endphp
            <div class="horse-bar">
                <span>{{ $name }}</span>
                <div class="progress" role="progressbar" aria-label="{{ $name }}" aria-valuenow="{{ $value }}" aria-valuemin="0" aria-valuemax="{{ \App\Models\Horse\HorseState::MAX_STAT }}">
                    <div class="progress-bar" style="width: {{ $value }}%;"></div>
                </div>
                <strong>{{ $value }}</strong>
            </div>
        @endforeach
    </div>
@endif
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
