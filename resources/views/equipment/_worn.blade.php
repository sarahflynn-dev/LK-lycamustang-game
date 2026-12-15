{{-- What a mustang or character is wearing. $wearer is either one. Set $inTab to leave out the card and heading --}}
@php
    $inTab ??= false;
    $worn = $wearer
        ->equipment()
        ->with('stack.item')
        ->get();
    $isOwner = Auth::check() && Auth::user()->id == $wearer->user_id;
    $canManage = $isOwner || (Auth::check() && Auth::user()->hasPower('manage_mustangs'));
    $wearerUrl = 'equipment/' . $wearer::wearerType() . '/' . $wearer->id;
    // Only characters have slots
    $slots = $wearer::wearerType() == 'character' ? $wearer->slots : null;
@endphp
@if ($worn->count() || $isOwner || $inTab)
    <div class="{{ $inTab ? '' : 'card mb-3' }}" id="equipment">
        <div class="{{ $inTab ? '' : 'card-body' }}">
            @if (!$inTab)
                <h4>Tack &amp; Equipment</h4>
            @endif
            @if ($slots !== null && $canManage)
                <p class="mb-2">{{ $worn->count() }} of {{ $slots }} slots used.</p>
            @endif
            @if ($worn->count())
                <ul class="equipment-list list-unstyled mb-0" id="equipmentList">
                    @foreach ($worn as $equipment)
                        <li class="equipment-row" data-id="{{ $equipment->id }}">
                            @if ($canManage && $worn->count() > 1)
                                <i class="fas fa-arrows-alt-v equipment-handle" aria-hidden="true"></i>
                            @endif
                            @if ($equipment->stack->item->imageUrl)
                                <img src="{{ $equipment->stack->item->imageUrl }}" alt="" />
                            @endif
                            <div class="equipment-name">
                                {!! $equipment->stack->item->displayName !!}
                                @foreach ($equipment->stack->item->equipmentTags as $tag)
                                    {!! $tag->displayTag !!}
                                @endforeach
                            </div>
                            @if ($canManage)
                                @if ($worn->count() > 1)
                                    <button type="button" class="btn btn-sm btn-secondary equipment-move" data-move="up" aria-label="Move {{ $equipment->stack->item->name }} up"><i class="fas fa-chevron-up"></i></button>
                                    <button type="button" class="btn btn-sm btn-secondary equipment-move" data-move="down" aria-label="Move {{ $equipment->stack->item->name }} down"><i class="fas fa-chevron-down"></i></button>
                                @endif
                                {!! Form::open(['url' => 'equipment/remove/' . $equipment->id]) !!}
                                {!! Form::button('Remove', ['type' => 'submit', 'class' => 'btn btn-sm btn-outline-danger', 'aria-label' => 'Remove ' . $equipment->stack->item->name]) !!}
                                {!! Form::close() !!}
                            @endif
                        </li>
                    @endforeach
                </ul>
                @if ($canManage && $worn->count() > 1)
                    {!! Form::open(['url' => $wearerUrl . '/sort', 'class' => 'text-right mt-3']) !!}
                    {!! Form::hidden('sort', $worn->pluck('id')->implode(','), ['id' => 'equipmentOrder']) !!}
                    {!! Form::submit('Save Order', ['class' => 'btn btn-primary']) !!}
                    {!! Form::close() !!}
                @endif
            @endif

            @if ($isOwner)
                @php $spare = $wearer->getSpareEquipment(); @endphp
                @if ($slots !== null && $worn->count() >= $slots)
                    <p class="text-muted mt-3 mb-0">Every slot is full. Remove something to change it{{ $wearer->nextSlotPrice === null ? '' : ', or buy another slot' }}.</p>
                @elseif ($spare->count())
                    {!! Form::open(['url' => $wearerUrl . '/equip', 'class' => 'equipment-add mt-3']) !!}
                    {!! Form::select('item_id', $spare->all(), null, ['class' => 'form-control', 'placeholder' => 'Choose from your inventory', 'aria-label' => 'Item to equip', 'required']) !!}
                    {!! Form::submit('Equip', ['class' => 'btn btn-primary']) !!}
                    {!! Form::close() !!}
                @elseif (!$worn->count())
                    <p class="text-muted mb-0">Nothing equipped.</p>
                @endif
                @if ($slots !== null && $wearer->nextSlotPrice !== null && ($currency = $wearer::slotCurrency()))
                    @php
                        $price = $wearer->nextSlotPrice;
                        $balance = (int) App\Models\User\UserCurrency::where('user_id', $wearer->user_id)
                            ->where('currency_id', $currency->id)
                            ->value('quantity');
                    @endphp
                    <hr />
                    {!! Form::open([
                        'url' => $wearerUrl . '/buy-slot',
                        'class' => 'equipment-add align-items-center justify-content-between',
                        'onsubmit' => 'return confirm(' . json_encode('Buy slot ' . ($slots + 1) . ' for ' . $price . ' ' . $currency->name . '?') . ')',
                    ]) !!}
                    {!! Form::hidden('price', $price) !!}
                    <div>
                        Slot {{ $slots + 1 }} costs <strong>{!! $currency->display($price) !!}</strong>.
                        <div class="small text-muted">You have {!! $currency->display($balance) !!}.</div>
                    </div>
                    {!! Form::submit('Buy Slot', ['class' => 'btn btn-primary'] + ($balance < $price ? ['disabled'] : [])) !!}
                    {!! Form::close() !!}
                @endif
            @elseif (!$worn->count())
                <p class="text-muted mb-0">Nothing equipped.</p>
            @endif
        </div>
    </div>
    @if ($canManage && $worn->count() > 1)
        <script>
            $(document).ready(function() {
                var $list = $('#equipmentList');

                function update() {
                    $('#equipmentOrder').val($list.children().map(function() {
                        return $(this).data('id');
                    }).get().join(','));
                    $list.find('.equipment-move').prop('disabled', false);
                    $list.find('[data-move=up]').first().prop('disabled', true);
                    $list.find('[data-move=down]').last().prop('disabled', true);
                }
                $list.sortable({
                    handle: '.equipment-handle',
                    axis: 'y',
                    stop: update
                });
                $list.on('click', '.equipment-move', function() {
                    var $row = $(this).closest('li');
                    $(this).data('move') === 'up' ? $row.prev().before($row) : $row.next().after($row);
                    update();
                    $(this).is(':disabled') ? $row.find('.equipment-move:enabled').first().focus() : $(this).focus();
                });
                update();
            });
        </script>
    @endif
@endif
