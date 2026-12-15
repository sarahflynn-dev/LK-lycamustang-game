@php
    $mustangs = \App\Models\Mustang\Mustang::visible(Auth::check() ? Auth::user() : null)
        ->geno(0)
        ->orderBy('slug', 'DESC')
        ->get()
        ->pluck('fullName', 'slug')
        ->toArray();
@endphp

<div class="sales-mustang-entry mb-3 card">
    <div class="card-body">
        <div class="text-right"><a href="#" class="remove-mustang text-muted"><i class="fas fa-times"></i></a></div>
        <div class="row">
            <div class="col-md-2 align-items-stretch d-flex">
                <div class="d-flex text-center align-items-center">
                    <div class="mustang-image-blank hide">Enter mustang code.</div>
                    <div class="mustang-image-loaded">
                        @include('home._mustang', ['mustang' => $mustang->mustang])
                        {!! Form::hidden('image_id[]', $mustang->image_id) !!}
                    </div>
                </div>
            </div>
            <div class="col-md-10">
                <div class="form-group">
                    {!! Form::label('slug[]', 'Mustang Code') !!}
                    {!! Form::select('slug[]', $mustangs, $mustang->mustang->slug, ['class' => 'form-control mustang-code', 'placeholder' => 'Select Mustang']) !!}
                </div>
                <div class="mustang-details">
                    <h4>Sale Details</h4>

                    <div class="form-group mb-2">
                        {!! Form::label('Type') !!}
                        {!! Form::select('sale_type[]', ['flatsale' => 'Flatsale', 'auction' => 'Auction', 'ota' => 'OTA', 'xta' => 'XTA', 'raffle' => 'Raffle', 'flaffle' => 'Flatsale Raffle', 'pwyw' => 'Pay What You Want'], $mustang->type, [
                            'class' => 'form-control mustang-sale-type',
                            'placeholder' => 'Select Sale Type',
                        ]) !!}
                    </div>

                    <div class="saleType">
                        <div class="mb-3 {{ $mustang->type == 'flatsale' || $mustang->type == 'flaffle' ? 'show' : 'hide' }} flatOptions">
                            <div class="form-group">
                                {!! Form::label('Price') !!}
                                {!! Form::number('price[]', isset($mustang->data['price']) ? $mustang->data['price'] : null, ['class' => 'form-control', 'placeholder' => 'Enter a Cost']) !!}
                            </div>
                        </div>

                        <div class="mb-3 {{ $mustang->type == 'auction' ? 'show' : 'hide' }} auctionOptions">
                            <div class="form-group">
                                {!! Form::label('Starting Bid') !!}
                                {!! Form::number('starting_bid[]', isset($mustang->data['starting_bid']) ? $mustang->data['starting_bid'] : null, ['class' => 'form-control', 'placeholder' => 'Enter a Starting Bid']) !!}
                            </div>
                            <div class="form-group">
                                {!! Form::label('Minimum Increment') !!}
                                {!! Form::number('min_increment[]', isset($mustang->data['min_increment']) ? $mustang->data['min_increment'] : null, ['class' => 'form-control', 'placeholder' => 'Enter a Minimum Increment']) !!}
                            </div>
                        </div>

                        <div class="mb-3 {{ $mustang->type == 'auction' || $mustang->type == 'xta' || $mustang->type == 'ota' ? 'show' : 'hide' }} xtaOptions">
                            <div class="form-group">
                                {!! Form::label('Autobuy (Optional)') !!}
                                {!! Form::number('autobuy[]', isset($mustang->data['autobuy']) ? $mustang->data['autobuy'] : null, ['class' => 'form-control', 'placeholder' => 'Enter an Autobuy']) !!}
                            </div>
                            <div class="form-group">
                                {!! Form::label('End Point (Optional)') !!}
                                {!! Form::text('end_point[]', isset($mustang->data['end_point']) ? $mustang->data['end_point'] : null, ['class' => 'form-control', 'placeholder' => 'Provide information about when bids/offers close']) !!}
                            </div>
                        </div>

                        <div class="mb-3 {{ $mustang->type == 'pwyw' || $mustang->type == 'ota' || $mustang->type == 'xta' ? 'show' : 'hide' }} pwywOptions">
                            <div class="form-group">
                                {!! Form::label('Minimum Offer (Optional)') !!}
                                {!! Form::number('minimum[]', isset($mustang->data['minimum']) ? $mustang->data['minimum'] : null, ['class' => 'form-control', 'placeholder' => 'Enter a Minimum']) !!}
                            </div>
                        </div>
                    </div>

                    <div class="form-group mt-2">
                        {!! Form::label('Notes (Optional)') !!}
                        {!! Form::text('description[]', $mustang->description, ['class' => 'form-control', 'placeholder' => 'Provide any additional notes necessary']) !!}
                    </div>

                    <div class="form-group mb-4">
                        {!! Form::label('Link (Optional)') !!} {!! add_help('The URL for where to buy, bid, etc. on the mustang.') !!}
                        {!! Form::text('link[]', $mustang->link, ['class' => 'form-control', 'placeholder' => 'URL']) !!}
                    </div>

                    @if ($sales->mustangs->count() > 1)
                        <div class="form-group text-right">
                            {!! Form::checkbox('mustang_is_open[' . $mustang->mustang->slug . ']', 1, $mustang->is_open, ['class' => 'form-check-input', 'data-toggle' => 'toggle']) !!}
                            {!! Form::label('mustang_is_open', 'Is Open', ['class' => 'form-check-label ml-3']) !!} {!! add_help('Whether or not this particular mustang is open or available. If the sale post itself is closed, all mustang sales attached will also be displayed as closed.') !!}
                        </div>
                    @else
                        {!! Form::hidden('mustang_is_open[' . $mustang->mustang->slug . ']', 1) !!}
                    @endif

                    {!! Form::hidden('new_entry[]', 0) !!}
                </div>
            </div>
        </div>
    </div>
</div>
