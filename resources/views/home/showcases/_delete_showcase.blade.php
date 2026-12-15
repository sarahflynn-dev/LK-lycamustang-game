@if ($showcase)
    {!! Form::open(['url' => __('showcase.showcases') . '/delete/' . $showcase->id]) !!}

    <p>You are about to delete the {{ __('showcase.showcase') }} <strong>{{ $showcase->name }}</strong>. Any items in it go back to {{ $showcase->user_id == Auth::user()->id ? 'your' : $showcase->user->name . '\'s' }} inventory. This can't be undone.</p>
    <p>To hide it for now instead, untick Visible on its edit page.</p>

    <div class="text-right">
        {!! Form::submit('Delete ' . ucfirst(__('showcase.showcase')), ['class' => 'btn btn-danger']) !!}
    </div>

    {!! Form::close() !!}
@else
    Invalid {{ __('showcase.showcase') }} selected.
@endif
