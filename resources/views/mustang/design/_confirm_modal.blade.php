@if ($request->user_id == Auth::user()->id)
    @if ($request->isComplete)
        <p>This will submit the {{ $request->isRegistration ? 'registration' : 'design approval request' }}. While the request is in the queue, <u>you will not be able to edit it</u>. </p>
        @php
            [$feeCurrency, $fee] = $request->isRegistration ? $request->mustang->registrationFee : [null, 0];
            $balance =
                $fee && $feeCurrency
                    ? (int) App\Models\User\UserCurrency::where('user_id', $request->user_id)
                        ->where('currency_id', $feeCurrency->id)
                        ->value('quantity')
                    : 0;
        @endphp
        @if ($fee > 0 && $feeCurrency)
            <div class="alert alert-info">
                Submitting costs <strong>{!! $feeCurrency->display($fee) !!}</strong>, the fee for {{ $request->mustang->registration_image_id ? 'updating a registration' : 'a first registration' }}.
                You have {!! $feeCurrency->display($balance) !!}. If staff reject the request or send it back to you, the fee is refunded.
            </div>
        @endif
        <p>Are you sure you want to submit this request?</p>
        {!! Form::open(['url' => 'designs/' . $request->id . '/submit', 'class' => 'text-right']) !!}
        {!! Form::submit($fee > 0 && $feeCurrency ? 'Pay and Submit' : 'Submit Request', ['class' => 'btn btn-primary'] + ($fee > 0 && $feeCurrency && $balance < $fee ? ['disabled'] : [])) !!}
        {!! Form::close() !!}
    @else
        <p class="text-danger">Not all sections have been completed yet. Please visit the necessary tab(s) and click Save to update them, even if no modifications to the information are needed.</p>
        <div class="text-right">
            <button class="btn btn-primary" disabled>Submit Request</button>
        </div>
    @endif
@else
    <div>You cannot submit this request.</div>
@endif
