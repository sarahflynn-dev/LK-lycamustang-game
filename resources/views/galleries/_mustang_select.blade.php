@php
    if (!isset($mustangs)) {
        $mustangs = \App\Models\Mustang\Mustang::visible(Auth::check() ? Auth::user() : null)
            ->geno(0)
            ->orderBy('slug', 'DESC')
            ->get()
            ->pluck('fullName', 'slug')
            ->toArray();
    }
@endphp

<div id="mustangComponents" class="hide">
    <div class="submission-mustang submission-character mb-3" data-type="mustang">
        <div class="row">
            <div class="col-md-4">
                <div>
                    <div class="mustang-image-blank">Enter mustang code.</div>
                    <div class="mustang-image-loaded hide"></div>
                </div>
            </div>
            <div class="col-10 col-md-7">
                <div class="form-group">
                    {!! Form::select('slug[]', $mustangs, null, ['class' => 'form-control mustang-code character-code', 'placeholder' => 'Mustang Code (EX-001, for example)']) !!}
                </div>
                @include('galleries._xp_choices', ['type' => 'mustang', 'show' => false, 'chosen' => []])
            </div>
            <div class="col-2 col-md-1 text-right">
                <a href="#" class="remove-character text-muted" aria-label="Remove mustang"><i class="fas fa-times"></i></a>
            </div>
        </div>
    </div>
</div>

<div id="handlerComponents" class="hide">
    @include('galleries._handler_row', ['handler' => null, 'chosen' => []])
</div>

<div id="xpAddonComponents" class="hide">
    @include('galleries._xp_addon_row', ['addon' => []])
</div>
