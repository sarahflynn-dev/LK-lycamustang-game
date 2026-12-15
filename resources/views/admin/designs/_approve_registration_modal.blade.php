<p>This approves the registration. The mustang gets the Registered Title <strong>{{ $request->registered_name }}</strong>
    @if ($request->mustang->registered_name && $request->mustang->registered_name != $request->registered_name)
        (replacing {{ $request->mustang->registered_name }})
    @endif
    , and the artwork becomes its Registration tab, which opens first on its page. The base artwork stays on the masterlist, and the traits don't change.
</p>
@if ($request->mustang->registration_image_id)
    <p>The current registration artwork stays in the mustang's image history.</p>
@endif
<p>Any attached items and currency are used up{{ $request->fee_amount ? ', and the fee is kept' : '' }}.</p>
{!! Form::open(['url' => 'admin/designs/edit/' . $request->id . '/approve']) !!}
<div class="text-right">
    {!! Form::submit('Approve Registration', ['class' => 'btn btn-success']) !!}
</div>
{!! Form::close() !!}
