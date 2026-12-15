{{-- Applies a background from the inventory. Only the item's owner can. An item for both mustangs and characters still gets one form --}}
@php $fits = $item->backgroundFits; @endphp
@if ($stack->first()->user_id == $user->id && config('lorekeeper.equipment.backgrounds.' . $tag->tag) == $fits[0])
    @php
        $wearers = array_filter([
            'My Mustangs' => in_array('mustang', $fits)
                ? App\Models\Mustang\Mustang::geno(0)
                    ->where('user_id', $user->id)
                    ->orderBy('sort', 'DESC')
                    ->get()
                    ->mapWithKeys(fn($mustang) => ['mustang-' . $mustang->id => $mustang->fullName])
                    ->all()
                : [],
            'My Characters' => in_array('character', $fits)
                ? App\Models\Character\Character::where('user_id', $user->id)
                    ->orderByDesc('sort')
                    ->orderByDesc('id')
                    ->get()
                    ->mapWithKeys(fn($character) => ['character-' . $character->id => $character->name])
                    ->all()
                : [],
        ]);
        $fitNames = implode(' and ', array_map(fn($fit) => config('lorekeeper.equipment.wearers.' . $fit . '.name'), $fits));
    @endphp
    <li class="list-group-item">
        <a class="card-title h5 collapse-title" data-toggle="collapse" href="#backgroundForm">Use as Background</a>
        <div id="backgroundForm" class="collapse">
            {!! Form::hidden('tag', $tag->tag) !!}
            <div class="mb-3"><img src="{{ $item->backgroundUrl($fits[0]) }}" class="mw-100 rounded" style="max-height: 200px;" alt="Preview of {{ $item->name }}" /></div>
            @if ($wearers)
                <p>This stays in your inventory, but can't be sent or sold while it's in use. It replaces any background already there.</p>
                <div class="form-group">
                    {!! Form::select('wearer', $wearers, null, ['class' => 'form-control', 'placeholder' => 'Choose who it goes behind', 'aria-label' => 'Who it goes behind']) !!}
                </div>
                <div class="text-right">
                    {!! Form::button('Apply', ['class' => 'btn btn-primary', 'name' => 'action', 'value' => 'act', 'type' => 'submit']) !!}
                </div>
            @else
                <p class="mb-0">This is for {{ $fitNames }}, and you don't have any yet.</p>
            @endif
        </div>
    </li>
@endif
