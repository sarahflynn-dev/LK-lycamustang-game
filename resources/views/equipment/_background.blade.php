{{-- The background behind a mustang's or character's art. $wearer is either one --}}
@php
    $applied = $wearer
        ->background()
        ->with('stack.item')
        ->first();
    $isOwner = Auth::check() && Auth::user()->id == $wearer->user_id;
    $canManage = $isOwner || (Auth::check() && Auth::user()->hasPower('manage_mustangs'));
@endphp
@if ($applied || $isOwner)
    <div class="card mb-3" id="background">
        {{-- A character's page has card headers. A mustang's has plain headings --}}
        @if ($wearer::wearerType() == 'character')
            <div class="card-header">
                <h2 class="h4 mb-0">Background</h2>
            </div>
        @endif
        <div class="card-body">
            @if ($wearer::wearerType() != 'character')
                <h4>Background</h4>
            @endif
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
        </div>
    </div>
@endif
