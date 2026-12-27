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

<div class="submission-mustang submission-character mb-3" data-type="mustang">
    <div class="row">
        <div class="col-md-4">
            <div>
                <div class="mustang-image-blank hide">Enter mustang code.</div>
                <div class="mustang-image-loaded">
                    @include('galleries._mustang', ['mustang' => $mustang->mustang ? $mustang->mustang : $mustang])
                </div>
            </div>
        </div>
        <div class="col-10 col-md-7">
            <div class="form-group">
                {!! Form::select('slug[]', $mustangs, $mustang->mustang ? $mustang->mustang->slug : $mustang->slug, ['class' => 'form-control mustang-code character-code', 'placeholder' => 'Select Mustang']) !!}
            </div>
            @include('galleries._xp_choices', ['type' => 'mustang', 'show' => true, 'chosen' => $chosen ?? []])
        </div>
        <div class="col-2 col-md-1 text-right">
            <a href="#" class="remove-character text-muted" aria-label="Remove mustang"><i class="fas fa-times"></i></a>
        </div>
    </div>
</div>
