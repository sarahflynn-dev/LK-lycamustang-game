{{-- The player screen. Needs $storyline, $playUrl, $advanceUrl, $logUrl, $exitUrl and $startLabel. Shared by players and the staff preview. --}}
@php
    $isPreview = Request::is('admin/*');
@endphp
<div class="story-player" id="storyPlayer"></div>
<noscript>
    <div class="alert alert-warning">Story Mode needs JavaScript. Please turn it on and refresh the page.</div>
</noscript>

@section('scripts')
    @parent
    @if (!$isPreview)
        @include('story._assets')
    @endif
    <script>
        new StoryPlayer(document.getElementById('storyPlayer'), {
            playUrl: @json($playUrl),
            advanceUrl: @json($advanceUrl),
            logUrl: @json($logUrl),
            artUrl: @json($artUrl ?? null),
            galleryUrl: @json(url('gallery')),
            exitUrl: @json($exitUrl),
            startLabel: @json($startLabel),
            title: @json($storyline->name),
            cover: @json($storyline->imageUrl),
            isPreview: @json($isPreview),
            onState: function(state) {
                var points = document.getElementById('storyPoints');
                if (points && state.points) points.textContent = state.points.map(function(point) {
                    return point.name + ': ' + point.value;
                }).join(' · ');
            }
        });
    </script>
@endsection
