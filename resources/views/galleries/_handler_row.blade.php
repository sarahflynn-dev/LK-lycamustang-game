{{-- A handler on the submission form. $handler is null for the blank row that Add Handler copies. --}}
<div class="submission-mustang submission-character mb-3" data-type="handler">
    <div class="row">
        <div class="col-md-4">
            <div class="mustang-image-blank {{ $handler ? 'hide' : '' }}">Select a handler.</div>
            <div class="mustang-image-loaded {{ $handler ? '' : 'hide' }}">
                @if ($handler)
                    @include('galleries._handler', ['handler' => $handler])
                @endif
            </div>
        </div>
        <div class="col-10 col-md-7">
            <div class="form-group">
                {!! Form::select('handler_id[]', $xpForm['handlers'], $handler->id ?? null, ['class' => 'form-control character-code', 'placeholder' => 'Select Handler', 'aria-label' => 'Handler']) !!}
            </div>
            @include('galleries._xp_choices', ['type' => 'handler', 'show' => (bool) $handler])
        </div>
        <div class="col-2 col-md-1 text-right">
            <a href="#" class="remove-character text-muted" aria-label="Remove handler"><i class="fas fa-times"></i></a>
        </div>
    </div>
</div>
