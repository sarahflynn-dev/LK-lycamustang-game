@php
    $seller = $sales->seller ?? Auth::user();
    $handles = $seller->aliases()->visible()->get();
@endphp

<h3>Seller</h3>

<div class="form-group">
    {!! Form::label('seller_link', 'Ko-fi or Toyhouse Link') !!} {!! add_help('Buyers see this on the sales post. It has to be a page on ko-fi.com or toyhou.se.') !!}
    {!! Form::text('seller_link', $sales->seller_link, ['class' => 'form-control', 'required', 'maxlength' => 191, 'placeholder' => 'https://ko-fi.com/username']) !!}
</div>

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            {!! Form::label('payment_platform', 'Payment Platform (Optional)') !!}
            {!! Form::text('payment_platform', $sales->payment_platform, ['class' => 'form-control', 'maxlength' => 50, 'list' => 'paymentPlatforms', 'placeholder' => 'PayPal, Cash App, Chime...']) !!}
            <datalist id="paymentPlatforms">
                @foreach (['PayPal', 'Cash App', 'Chime', 'Venmo', 'Zelle', 'Ko-fi', 'Stripe'] as $platform)
                    <option value="{{ $platform }}"></option>
                @endforeach
            </datalist>
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            {!! Form::label('payment_tag', 'Payment Tag (Optional)') !!} {!! add_help('A $username, an @username, an email address, or a link to an invoice.') !!}
            {!! Form::text('payment_tag', $sales->payment_tag, ['class' => 'form-control', 'maxlength' => 191, 'placeholder' => '$username, @username, email or invoice link', 'autocomplete' => 'off']) !!}
        </div>
    </div>
</div>

<div class="form-group">
    {{-- Left usable if it's already on, so that saving can't turn it off and show a hidden tag --}}
    {!! Form::checkbox('pm_seller', 1, $sales->pm_seller, ['class' => 'form-check-input', 'id' => 'pm_seller', 'data-toggle' => 'toggle'] + ($handles->count() || $sales->pm_seller ? [] : ['disabled'])) !!}
    {!! Form::label('pm_seller', 'PM Seller', ['class' => 'form-check-label ml-3']) !!} {!! add_help('Buyers are asked to message the seller for payment details. You can leave the payment tag empty, or fill it in and only staff who edit sales will see it.') !!}
    <div class="text-muted small mt-1">
        @if ($handles->count())
            Hides the payment tag. Buyers see {{ $sales->id && $seller->id != Auth::user()->id ? $seller->name . '\'s' : 'your' }} linked {{ $handles->count() == 1 ? 'account' : 'accounts' }} instead: {{ $handles->map(fn($handle) => $handle->alias . ' (' . $handle->config['full_name'] . ')')->implode(', ') }}.
        @elseif ($seller->id == Auth::user()->id)
            To use this, <a href="{{ url('account/aliases') }}">link an account</a> to your profile and make sure it isn't hidden.
        @else
            To use this, {{ $seller->name }} needs an account linked to their profile that isn't hidden.
        @endif
    </div>
</div>
