@extends('mustang.layout', ['isGeno' => $mustang->is_geno])

@section('profile-title')
    Transferring {{ $mustang->fullName }}
@endsection

@section('meta-img')
    {{ $mustang->image->thumbnailUrl }}
@endsection

@section('profile-content')
    @if ($mustang->is_geno)
        {!! breadcrumbs(['Geno Masterlist' => 'genos', $mustang->fullName => $mustang->url, 'Transfer' => $mustang->url . '/transfer']) !!}
    @else
        {!! breadcrumbs([
            $mustang->category->masterlist_sub_id ? $mustang->category->sublist->name . ' Masterlist' : 'Discovered Mustangs' => $mustang->category->masterlist_sub_id ? 'sublist/' . $mustang->category->sublist->key : 'masterlist',
            $mustang->fullName => $mustang->url,
            'Transfer' => $mustang->url . '/transfer',
        ]) !!}
    @endif

    @include('mustang._header', ['mustang' => $mustang])

    @if ($mustang->user_id == Auth::user()->id)
        <h3>Transfer Mustang</h3>
        @if (!$mustang->is_sellable && !$mustang->is_tradeable && !$mustang->is_giftable)
            <p>This mustang cannot be transferred.</p>
        @elseif($mustang->transferrable_at && $mustang->transferrable_at->isFuture())
            <p>This mustang is on transfer cooldown until <strong>{!! format_date($mustang->transferrable_at) !!}</strong> ({{ $mustang->transferrable_at->diffForHumans() }}). It cannot be transferred until then.</p>
        @elseif($transfer)
            <div class="card bg-light mb-3">
                <div class="card-body">
                    <p>
                        This mustang is already in a transfer to {!! $transfer->recipient->displayName !!}.
                    </p>
                    <div class="text-right">
                        {!! Form::open(['url' => 'mustangs/transfer/act/' . $transfer->id]) !!}
                        {!! Form::submit('Cancel', ['class' => 'btn btn-danger', 'name' => 'action']) !!}
                        {!! Form::close() !!}
                    </div>
                </div>
            </div>
        @elseif($mustang->trade_id)
            <p>This mustang is currently attached to a trade. (<a href="{{ $mustang->trade->url }}">View Trade</a>)</p>
        @else
            <p>
                Transfers require the recipient to confirm that they want to receive the mustang. Before the recipient makes the confirmation, you may cancel the transfer, but cannot retrieve the mustang after it has been transferred.
                @if ($transfersQueue)
                    Additionally, a mod will need to approve of the transfer. There may be a wait until the recipient receives the mustang, even after they have confirmed the transfer.
                @endif
            </p>
            @if ($cooldown)
                <p>
                    After a mustang is transferred (transfer is accepted{{ $transfersQueue ? ' and approved' : '' }}), a cooldown of <strong>{{ $cooldown }}</strong> days will be applied. During this time, the mustang cannot be transferred to
                    another person.
                </p>
            @endif
            {!! Form::open(['url' => $mustang->url . '/transfer']) !!}
            <div class="form-group">
                {!! Form::label('recipient_id', 'Recipient') !!}
                {!! Form::select('recipient_id', $userOptions, old('recipient_id'), ['class' => 'form-control selectize', 'placeholder' => 'Select User']) !!}
            </div>
            <div class="form-group">
                {!! Form::label('user_reason', 'Reason for Transfer (Required)') !!}
                {!! Form::text('user_reason', '', ['class' => 'form-control']) !!}
            </div>
            <div class="text-right">
                {!! Form::submit('Send Transfer', ['class' => 'btn btn-primary']) !!}
            </div>
            {!! Form::close() !!}
        @endif
    @endif

    @if (Auth::user()->hasPower('manage_mustangs'))
        <h3>Admin Transfer</h3>
        <div class="alert alert-warning">
            You are editing this mustang as a staff member.
        </div>
        <p>This will transfer the mustang automatically, without requiring the recipient to confirm the transfer. You may also transfer a mustang that is marked non-transferrable, or still under cooldown. Both the old and new owners will be notified
            of the transfer.</p>
        <p>Fill in either of the recipient fields - if transferring to an off-site user, leave the recipient field blank and vice versa.</p>
        {!! Form::open(['url' => $mustang->is_geno ? 'admin/geno/' . $mustang->id . '/transfer' : 'admin/mustang/' . $mustang->slug . '/transfer']) !!}
        <div class="form-group">
            {!! Form::label('recipient_id', 'Recipient') !!}
            {!! Form::select('recipient_id', $userOptions, old('recipient_id'), ['class' => 'form-control selectize', 'placeholder' => 'Select User']) !!}
        </div>
        <div class="form-group">
            {!! Form::label('recipient_url', 'Recipient Url') !!} {!! add_help('Mustangs can only be transferred to offsite user URLs from site(s) used for authentication.') !!}
            {!! Form::text('recipient_url', old('recipient_url'), ['class' => 'form-control']) !!}
        </div>
        <div class="form-group">
            {!! Form::label('cooldown', 'Transfer Cooldown (days)') !!}
            {!! Form::text('cooldown', $cooldown, ['class' => 'form-control']) !!}
        </div>
        <div class="form-group">
            {!! Form::label('reason', 'Reason for Transfer (optional)') !!}
            {!! Form::text('reason', '', ['class' => 'form-control']) !!}
        </div>
        <div class="text-right">
            {!! Form::submit('Send Transfer', ['class' => 'btn btn-primary']) !!}
        </div>
        {!! Form::close() !!}
    @endif

@endsection
@section('scripts')
    @parent
    <script>
        $('.selectize').selectize();
    </script>
@endsection
