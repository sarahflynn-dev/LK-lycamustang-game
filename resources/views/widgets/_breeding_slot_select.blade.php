{{-- Picks breeding slots for a trade. $slotOptions is from BreedingSlotManager::tradeOptions() --}}
<h3>Your Breeding Slots</h3>
<div class="card mb-3">
    <div class="card-body">
        @foreach ($slotOptions['slots'] as $slot)
            <div class="custom-control custom-checkbox mb-2">
                {!! Form::checkbox('breeding_slot_id[]', $slot->id, in_array($slot->id, $slotOptions['attached']), ['class' => 'custom-control-input', 'id' => 'breedingSlot' . $slot->id]) !!}
                <label class="custom-control-label" for="breedingSlot{{ $slot->id }}">1 slot for {{ $slot->mustang->fullName }}</label>
            </div>
        @endforeach
        @foreach ($slotOptions['horses'] as $horse)
            <div class="d-flex align-items-center mb-2">
                {!! Form::number('breeding_slot_count[' . $horse->id . ']', 0, ['class' => 'form-control form-control-sm mr-2', 'style' => 'width: 70px;', 'min' => 0, 'max' => $horse->slots_free, 'id' => 'breedingSlots' . $horse->id]) !!}
                <label class="mb-0" for="breedingSlots{{ $horse->id }}">of {{ $horse->fullName }}'s {{ $horse->slots_free }} free {{ $horse->slots_free == 1 ? 'slot' : 'slots' }}</label>
            </div>
        @endforeach
        @if ($slotOptions['slots']->isEmpty() && $slotOptions['horses']->isEmpty())
            <p class="mb-0">{{ Auth::user()->isWildHerd ? 'You need an open Facility to give away breeding slots.' : 'You don\'t have any breeding slots to trade.' }}</p>
        @endif
    </div>
</div>
