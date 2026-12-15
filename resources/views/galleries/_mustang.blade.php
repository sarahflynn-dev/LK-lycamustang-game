@if ($mustang)
    <div class="mustang-info float-left mr-2" data-id="{{ $mustang->id }}"><img src="{{ $mustang->image->thumbnailUrl }}" class="mustang-thumb mustang-thumb-sm" alt="Thumbnail image for {{ $mustang->fullName }}" /></div>
    <div><a href="{{ $mustang->url }}">{{ isset($mustang->name) ? $mustang->fullName : $mustang->slug }}</a></div>
@else
    <div class="text-danger mustang-info" data-id="0">Mustang not found.</div>
@endif
