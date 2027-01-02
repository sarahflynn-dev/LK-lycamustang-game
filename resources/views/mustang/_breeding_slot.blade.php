{{-- A reserved breeding slot, and what the user can do with it. $showHorse adds which horse it's for --}}
@php
    $me = Auth::user();
    $isHolder = $me && $slot->holder_id == $me->id;
    $isOfferedTo = $me && $slot->offered_to_id == $me->id;
    $isOfferedBy = $me && $slot->offered_to_id && $slot->offered_by_id == $me->id;
    $isOwner = $me && $slot->mustang->user_id == $me->id;
    $isParty = $isOfferedTo || $isOfferedBy;
    $price = $slot->price ? $slot->currency?->display($slot->price) : null;
@endphp
<div class="card mb-2">
    <div class="card-body py-2">
        <div class="d-sm-flex align-items-center">
            <div class="mr-sm-3 mb-2 mb-sm-0">
                @if ($showHorse ?? false)
                    <strong><a href="{{ $slot->mustang->url }}/breeding-slots">{{ $slot->mustang->fullName }}</a></strong>
                    <div class="small">{{ $slot->mustang->sex }}, {{ $slot->mustang->genotype ?: 'no genotype' }}</div>
                @endif
                @if ($slot->holder_id)
                    <div>{!! $isHolder ? 'Yours' : 'Held by ' . $slot->holder->displayName !!}{{ $slot->trade_id ? ', in a trade' : '' }}</div>
                @elseif ($slot->trade_id)
                    <div>In a trade</div>
                @endif
                @if ($slot->offered_to_id)
                    <div>
                        {!! $isOfferedTo ? 'Offered to you by ' . $slot->offeredBy->displayName : 'Reserved for ' . $slot->offeredTo->displayName . ', waiting for an answer' !!}
                        @if ($isParty)
                            <span class="small text-muted">{!! $price ? 'Price: ' . $price : 'Gift' !!}</span>
                        @endif
                    </div>
                @endif
            </div>
            <div class="ml-auto text-sm-right">
                @if ($isOfferedTo)
                    {!! Form::open(['url' => 'breeding-slots/' . $slot->id . '/accept', 'class' => 'd-inline']) !!}
                    {!! Form::hidden('price', $slot->price) !!}
                    {!! Form::hidden('currency_id', $slot->currency_id) !!}
                    {!! Form::submit($price ? 'Buy' : 'Accept', ['class' => 'btn btn-success btn-sm']) !!}
                    {!! Form::close() !!}
                @endif
                @if ($isParty)
                    {!! Form::open(['url' => 'breeding-slots/' . $slot->id . '/cancel', 'class' => 'd-inline']) !!}
                    {!! Form::submit($isOfferedTo ? 'Decline' : ($slot->holder_id ? 'Take Back Offer' : 'Unlink'), ['class' => 'btn btn-outline-danger btn-sm']) !!}
                    {!! Form::close() !!}
                @endif
                @if ($slot->trade_id && ($isHolder || $isOwner) && ($slot->trade->sender_id == $me->id || $slot->trade->recipient_id == $me->id))
                    <a href="{{ $slot->trade->url }}" class="btn btn-outline-primary btn-sm">View Trade</a>
                @endif
                @if ($isHolder && !$slot->offered_to_id && !$slot->trade_id)
                    <a href="{{ url('mustangs?tab=breeding') }}" class="btn btn-primary btn-sm">Breed</a>
                    <a href="#passOn{{ $slot->id }}" class="btn btn-outline-primary btn-sm" data-toggle="collapse">Gift or Sell</a>
                    @if (!$isOwner && $slot->mustang->user_id)
                        {!! Form::open(['url' => 'breeding-slots/' . $slot->id . '/give-back', 'class' => 'd-inline', 'onsubmit' => "return confirm('Give this slot back to the owner? You won\'t get anything for it.')"]) !!}
                        {!! Form::submit('Give Back', ['class' => 'btn btn-outline-danger btn-sm']) !!}
                        {!! Form::close() !!}
                    @endif
                @elseif ($isOwner && $slot->holder_id && !$isHolder && !$slot->offered_to_id && !$slot->trade_id)
                    {!! Form::open(['url' => 'breeding-slots/' . $slot->id . '/ask-back', 'class' => 'd-inline']) !!}
                    {!! Form::submit('Ask for It Back', ['class' => 'btn btn-outline-primary btn-sm']) !!}
                    {!! Form::close() !!}
                @endif
            </div>
        </div>
        @if ($isHolder && !$slot->offered_to_id && !$slot->trade_id)
            <div class="collapse pt-3" id="passOn{{ $slot->id }}">
                @include('mustang._breeding_slot_form', ['url' => 'breeding-slots/' . $slot->id . '/pass-on', 'button' => 'Offer Slot', 'key' => $slot->id])
            </div>
        @endif
    </div>
</div>
