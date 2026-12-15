@if ($mustang)
    <div class="mustang-info" data-id="{{ $mustang->id }}"><img src="{{ $mustang->image->thumbnailUrl }}" class="mustang-thumb" alt="Thumbnail for {{ $mustang->fullName }}" /></div>
    <div class="text-center"><a href="{{ $mustang->url }}">{{ $mustang->slug }}</a></div>
    @if (!$mustang->is_visible && Auth::check() && Auth::user()->isStaff)
        <div class="text-danger mustang-info" data-id="0"><i class="fas fa-eye-slash mr-1"></i> Mustang hidden from public view.</div>
    @endif
@else
    <div class="text-danger mustang-info" data-id="0">Mustang not found.</div>
@endif
