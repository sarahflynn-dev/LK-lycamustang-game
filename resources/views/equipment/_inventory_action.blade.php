{{-- Equips tack or apparel from the inventory. Only the item's owner can --}}
@if ($stack->first()->user_id == $user->id)
    @php
        $sizes = $item->sizes;
        $wearers = array_filter([
            'My Mustangs' => in_array('mustang', $sizes)
                ? App\Models\Mustang\Mustang::geno(0)
                    ->where('user_id', $user->id)
                    ->orderBy('sort', 'DESC')
                    ->get()
                    ->mapWithKeys(fn($mustang) => ['mustang-' . $mustang->id => $mustang->fullName])
                    ->all()
                : [],
            'My Characters' => in_array('character', $sizes)
                ? App\Models\Character\Character::where('user_id', $user->id)
                    ->orderByDesc('sort')
                    ->orderByDesc('id')
                    ->get()
                    ->mapWithKeys(fn($character) => ['character-' . $character->id => $character->name])
                    ->all()
                : [],
        ]);
    @endphp
    <li class="list-group-item">
        <a class="card-title h5 collapse-title" data-toggle="collapse" href="#equipForm">Equip</a>
        <div id="equipForm" class="collapse">
            {!! Form::hidden('tag', $tag->tag) !!}
            @if ($wearers)
                <p>This stays in your inventory, but can't be sent or sold while it's being worn. Fits {{ $item->sizeNames }}.</p>
                <div class="form-group">
                    {!! Form::select('wearer', $wearers, null, ['class' => 'form-control', 'placeholder' => 'Choose who will wear it', 'aria-label' => 'Who will wear it']) !!}
                </div>
                <div class="text-right">
                    {!! Form::button('Equip', ['class' => 'btn btn-primary', 'name' => 'action', 'value' => 'act', 'type' => 'submit']) !!}
                </div>
            @else
                <p class="mb-0">This fits {{ $item->sizeNames }}, and you don't have any yet.</p>
            @endif
        </div>
    </li>
@endif
