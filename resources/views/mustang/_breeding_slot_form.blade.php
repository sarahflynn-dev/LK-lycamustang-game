{{-- Gives or sells a breeding slot to another user --}}
@if (Auth::user()->isWildHerd)
    <p class="mb-0">You need an open Facility to give away breeding slots.</p>
@else
    {!! Form::open(['url' => $url]) !!}
    <div class="form-row">
        <div class="col-md-6 form-group">
            {!! Form::label('recipient_' . $key, 'User') !!}
            {!! Form::select('recipient_id', $userOptions, null, ['class' => 'form-control slot-user', 'id' => 'recipient_' . $key, 'placeholder' => 'Select User']) !!}
        </div>
        <div class="col-6 col-md-3 form-group">
            {!! Form::label('price_' . $key, 'Price') !!}
            {!! Form::number('price', null, ['class' => 'form-control', 'id' => 'price_' . $key, 'min' => 0, 'placeholder' => 'Gift']) !!}
        </div>
        <div class="col-6 col-md-3 form-group">
            {!! Form::label('currency_' . $key, 'Currency') !!}
            {!! Form::select('currency_id', $currencies, null, ['class' => 'form-control', 'id' => 'currency_' . $key]) !!}
        </div>
    </div>
    <div class="text-right">{!! Form::submit($button, ['class' => 'btn btn-primary']) !!}</div>
    {!! Form::close() !!}
@endif
