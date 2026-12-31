{{-- One horse on the herd page: its energy, daily care and training. $herd comes from HorseManager::herd() --}}
@php
    $state = $herd['states'][$mustang->id];
    $energy = $state->currentEnergy;
    $energyMax = \App\Helpers\Game::setting('energy_max');
    $trainCost = \App\Helpers\Game::setting('train_energy');
    $dailyLimit = \App\Helpers\Game::setting('train_daily_limit');
    $careDone = $herd['care'][$mustang->id];
    $careMissing = collect(\App\Services\HorseManager::CARE)->reject(fn($care, $action) => in_array($action, $careDone) || isset($herd['items'][$action]));
@endphp
<div class="card-body">
    <div class="horse-top">
        <a href="{{ $mustang->url }}" class="horse-picture"><img src="{{ $mustang->image->thumbnailUrl }}" class="img-thumbnail mustang-thumb" {!! $mustang->backdrop !!} alt="Thumbnail for {{ $mustang->fullName }}" /></a>
        <div class="horse-about">
            <div class="horse-name">
                <span class="h5 mb-0">
                    @if (Auth::user()->settings->selected_mustang_id == $mustang->id)
                        <i class="fas fa-star text-warning" title="Featured on your profile"></i>
                    @endif
                    {!! $mustang->displayName !!}
                </span>
                <span class="horse-handle text-muted" title="Drag to rearrange"><i class="fas fa-arrows-alt" aria-hidden="true"></i></span>
            </div>
            <div class="small text-muted">{{ $mustang->xpProgress['level']->name ?? 'No level' }} · {{ number_format($mustang->xp) }} XP</div>
            <div class="horse-bar">
                <span>Energy</span>
                <div class="progress" role="progressbar" aria-label="Energy" aria-valuenow="{{ $energy }}" aria-valuemin="0" aria-valuemax="{{ $energyMax }}">
                    <div class="progress-bar bg-success" style="width: {{ ($energy / $energyMax) * 100 }}%;"></div>
                </div>
                <strong>{{ $energy }}</strong>
            </div>
            <div class="small text-muted">
                @if ($state->energyFullAt)
                    Fully rested {!! pretty_date($state->energyFullAt) !!}
                @else
                    Fully rested
                @endif
            </div>
        </div>
    </div>

    <div class="horse-section">
        <strong>Today's Care</strong>
        <span class="small text-muted">
            @if ($state->currentStreak)
                {{ $state->currentStreak }} {{ $state->currentStreak == 1 ? 'day' : 'days' }} in a row{{ $state->hasCareBonus ? ' · training bonus active' : '' }}
            @endif
        </span>
    </div>
    <div class="horse-care">
        @foreach (\App\Services\HorseManager::CARE as $action => $care)
            @php $choices = $herd['items'][$action] ?? collect(); @endphp
            @if (in_array($action, $careDone))
                <span class="horse-care-done"><i class="fas fa-check" aria-hidden="true"></i>{{ $care['done'] }}</span>
            @elseif ($choices->isEmpty())
                <button type="button" class="btn btn-sm btn-outline-secondary" disabled><i class="{{ $care['icon'] }}" aria-hidden="true"></i>{{ $care['name'] }}</button>
            @else
                {!! Form::open(['url' => 'mustangs/' . $mustang->id . '/care', 'class' => 'horse-form dropdown', 'id' => null]) !!}
                <input type="hidden" name="action" value="{{ $action }}" />
                @if ($choices->count() == 1)
                    <button type="submit" class="btn btn-sm btn-outline-info" title="Uses 1 {{ $choices[0]->name }} ({{ $choices[0]->quantity }} left)"><i class="{{ $care['icon'] }}" aria-hidden="true"></i>{{ $care['name'] }}</button>
                @else
                    <button type="button" class="btn btn-sm btn-outline-info dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"><i class="{{ $care['icon'] }}" aria-hidden="true"></i>{{ $care['name'] }}</button>
                    <div class="dropdown-menu">
                        @foreach ($choices as $item)
                            <button type="submit" class="dropdown-item" name="item_id" value="{{ $item->id }}">{{ $item->name }} ({{ $item->quantity }})</button>
                        @endforeach
                    </div>
                @endif
                {!! Form::close() !!}
            @endif
        @endforeach
    </div>
    @if ($careMissing->count())
        <div class="small text-muted mt-1">You're out of items to {{ strtolower($careMissing->pluck('name')->join(', ', ' or ')) }} this horse.</div>
    @endif

    <div class="horse-section">
        <strong>Training</strong>
        <span class="small text-muted">{{ $trainCost }} energy each time</span>
    </div>
    @foreach (\App\Models\Horse\HorseState::STATS as $stat => $name)
        @php
            $raises = $herd['raises'][$mustang->id][$stat] ?? 0;
            $isBest = $state->$stat >= \App\Models\Horse\HorseState::MAX_STAT;
            $isDone = $raises >= $dailyLimit;
        @endphp
        <div class="horse-bar">
            <span>{{ $name }}</span>
            <div class="progress" role="progressbar" aria-label="{{ $name }}" aria-valuenow="{{ $state->$stat }}" aria-valuemin="0" aria-valuemax="{{ \App\Models\Horse\HorseState::MAX_STAT }}">
                <div class="progress-bar" style="width: {{ $state->$stat }}%;"></div>
            </div>
            <strong>{{ $state->$stat }}</strong>
            {!! Form::open(['url' => 'mustangs/' . $mustang->id . '/train', 'class' => 'horse-form', 'id' => null]) !!}
            <input type="hidden" name="stat" value="{{ $stat }}" />
            <button type="submit" class="btn btn-sm btn-outline-info" data-focus="{{ $stat }}" aria-label="Train {{ $name }}" {{ $isBest || $isDone || $energy < $trainCost ? 'disabled' : '' }}
                title="{{ $isBest ? 'Already at its best' : ($isDone ? 'Went up ' . $raises . ' times today, so try again tomorrow' : ($energy < $trainCost ? 'Not enough energy' : 'Can go up ' . ($dailyLimit - $raises) . ' more ' . ($dailyLimit - $raises == 1 ? 'time' : 'times') . ' today')) }}">{{ $isBest ? 'Best' : ($isDone ? 'Done' : 'Train') }}</button>
            {!! Form::close() !!}
        </div>
    @endforeach
    <div class="horse-result small mt-2"></div>
</div>
