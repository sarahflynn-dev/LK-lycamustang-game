@if ($handler)
    <div class="mustang-info float-left mr-2" data-id="{{ $handler->id }}">
        <div class="gallery-handler-thumb">@include('characters._portrait', ['character' => $handler])</div>
    </div>
    <div>{!! $handler->displayName !!}</div>
@else
    <div class="text-danger mustang-info" data-id="0">Handler not found.</div>
@endif
