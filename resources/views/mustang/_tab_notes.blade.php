@if ($mustang->parsed_description)
    <div class="parsed-text descriptioneditingparse">{!! $mustang->parsed_description !!}</div>
@else
    <div class="parsed-text descriptioneditingparse">No description given.</div>
@endif
@if (Auth::check() && Auth::user()->hasPower('manage_mustangs'))
    <div class="mt-3">
        <a href="#" class="btn btn-outline-info btn-sm edit-description" data-{{ $mustang->is_geno ? 'id' : 'slug' }}="{{ $mustang->is_geno ? $mustang->id : $mustang->slug }}"><i class="fas fa-cog"></i> Edit Description</a>
    </div>
@endif
