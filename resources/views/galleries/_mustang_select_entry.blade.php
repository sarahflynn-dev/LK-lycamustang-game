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

<div class="submission-mustang mb-3">
    <div class="row">
        <div class="col-md-4">
            <div>
                <div class="mustang-image-blank hide">Enter mustang code.</div>
                <div class="mustang-image-loaded">
                    @include('galleries._mustang', ['mustang' => $mustang->mustang ? $mustang->mustang : $mustang])
                </div>
            </div>
        </div>
        <div class="col-md-7">
            <div class="form-group">
                {!! Form::select('slug[]', $mustangs, $mustang->mustang ? $mustang->mustang->slug : $mustang->slug, ['class' => 'form-control mustang-code', 'placeholder' => 'Select Mustang']) !!}
            </div>
        </div>
        <div class="col-md-1 text-right">
            <a href="#" class="remove-mustang text-muted"><i class="fas fa-times"></i></a>
        </div>
    </div>
</div>
