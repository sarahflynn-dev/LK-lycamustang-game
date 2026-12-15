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
    <div class="submission-mustang mb-3">
        <div class="row">
            <div class="col-md-4">
                <div>
                    <div class="mustang-image-blank">Enter mustang code.</div>
                    <div class="mustang-image-loaded hide"></div>
                </div>
            </div>
            <div class="col-md-7">
                <div class="form-group">
                    {!! Form::select('slug[]', $mustangs, null, ['class' => 'form-control mustang-code', 'placeholder' => 'Mustang Code (EX-001, for example)']) !!}
                </div>
            </div>
            <div class="col-md-1 text-right">
                <a href="#" class="remove-mustang text-muted"><i class="fas fa-times"></i></a>
            </div>
        </div>
    </div>
</div>
