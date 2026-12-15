{{-- The registration fees, shown above the Registration queue. Only staff who can edit site settings can change them --}}
@php $canEditFees = Auth::user()->hasPower('edit_site_settings'); @endphp
<div class="card mb-3 registration-fees">
    <div class="card-body">
        <h2 class="h5">Registration Fees</h2>
        <p class="small text-muted">Taken from the owner when they submit a registration, and refunded if you reject it or send it back. Set either to 0 to make it free.</p>
        @if ($canEditFees)
            {!! Form::open(['url' => 'admin/designs/registration-fees']) !!}
            <div class="row align-items-end">
                <div class="col-md-3 form-group">
                    {!! Form::label('registration_fee_first', 'First Registration') !!}
                    {!! Form::number('registration_fee_first', old('registration_fee_first', $fees['first']), ['class' => 'form-control', 'min' => 0, 'max' => 1000000, 'required']) !!}
                </div>
                <div class="col-md-3 form-group">
                    {!! Form::label('registration_fee_update', 'Each Update') !!} {!! add_help('Charged when a mustang that is already registered changes its title or artwork.') !!}
                    {!! Form::number('registration_fee_update', old('registration_fee_update', $fees['update']), ['class' => 'form-control', 'min' => 0, 'max' => 1000000, 'required']) !!}
                </div>
                <div class="col-md-4 form-group">
                    {!! Form::label('registration_fee_currency', 'Currency') !!}
                    {!! Form::select('registration_fee_currency', $currencies, old('registration_fee_currency', $fees['currency']), ['class' => 'form-control', 'required']) !!}
                </div>
                <div class="col-md-2 form-group text-right">
                    {!! Form::submit('Save', ['class' => 'btn btn-primary']) !!}
                </div>
            </div>
            {!! Form::close() !!}
        @else
            @php $currencyName = $currencies[$fees['currency']] ?? 'Not set'; @endphp
            <div>First registration: <strong>{{ $fees['first'] }} {{ $currencyName }}</strong> ・ Each update: <strong>{{ $fees['update'] }} {{ $currencyName }}</strong></div>
            <div class="small text-muted mt-1">Only staff who can edit site settings can change these.</div>
        @endif
    </div>
</div>
