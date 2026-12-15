{{-- The background in use and the owner's choices. Shown in the Background card, or in a mustang's Background tab.
     Needs $wearer, $applied, $isOwner and $canManage, set by the file that includes it --}}
@if ($applied)
    <div class="equipment-row">
        @if ($applied->stack->item->imageUrl)
            <img src="{{ $applied->stack->item->imageUrl }}" alt="" />
        @endif
        <div class="equipment-name">{!! $applied->stack->item->displayName !!}</div>
        @if ($canManage)
            {!! Form::open(['url' => 'equipment/remove/' . $applied->id]) !!}
            {!! Form::button('Remove', ['type' => 'submit', 'class' => 'btn btn-sm btn-outline-danger', 'aria-label' => 'Remove ' . $applied->stack->item->name]) !!}
            {!! Form::close() !!}
        @endif
    </div>
@endif

@if ($isOwner)
    @php $spare = $wearer->getSpareBackgrounds(); @endphp
    @if ($spare->count())
        {!! Form::open(['url' => 'equipment/' . $wearer::wearerType() . '/' . $wearer->id . '/background', 'class' => 'equipment-add mt-3']) !!}
        {!! Form::select('item_id', $spare->all(), null, ['class' => 'form-control', 'placeholder' => 'Choose from your inventory', 'aria-label' => 'Background to use', 'required']) !!}
        {!! Form::submit($applied ? 'Swap' : 'Apply', ['class' => 'btn btn-primary']) !!}
        {!! Form::close() !!}
    @else
        <p class="text-muted {{ $applied ? 'mt-3' : '' }} mb-0">You don't own any {{ $applied ? 'other ' : '' }}backgrounds.</p>
    @endif
@endif
@if (!$applied && !$isOwner)
    <p class="text-muted mb-0">No background.</p>
@endif
