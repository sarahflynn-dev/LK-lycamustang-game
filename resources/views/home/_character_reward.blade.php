{{-- Lets a player choose who gets a mission's category reward. Empty if the mission has none --}}
@if ($mission && $mission->characterCategory)
    @php
        $limit = $mission->character_category_limit;
        $choices = App\Models\Character\Character::where('user_id', Auth::user()->id)
            ->where(fn($query) => $query->whereNull('character_category_id')->orWhere('character_category_id', '!=', $mission->character_category_id))
            ->with('category')
            ->orderByDesc('sort')
            ->orderByDesc('id')
            ->get();
        $label = fn($character) => $character->name . ($character->category ? ' (now ' . $character->category->name . ')' : '');
    @endphp
    <div class="card mb-3">
        <div class="card-header h2">Character Reward</div>
        <div class="card-body">
            <p>
                This mission can place {{ $limit == 1 ? 'one of your Characters' : 'up to ' . $limit . ' of your Characters' }} in {!! $mission->characterCategory->displayName !!}.
                They join once staff approve your entry, and leave any category they're in now.
            </p>
            @if (!$choices->count())
                <p class="mb-0">You don't have a Character who could join. You can still submit, or <a href="{{ url('characters/create') }}">create a Character</a> first.</p>
            @elseif ($limit == 1)
                {!! Form::select('character_ids[]', $choices->mapWithKeys(fn($character) => [$character->id => $label($character)])->all(), $selected[0] ?? null, ['class' => 'form-control', 'placeholder' => 'No one', 'aria-label' => 'Character']) !!}
            @else
                @foreach ($choices as $character)
                    <div class="custom-control custom-checkbox">
                        {!! Form::checkbox('character_ids[]', $character->id, in_array($character->id, $selected), ['class' => 'custom-control-input', 'id' => 'character' . $character->id]) !!}
                        {!! Form::label('character' . $character->id, $label($character), ['class' => 'custom-control-label']) !!}
                    </div>
                @endforeach
            @endif
        </div>
    </div>
@endif
