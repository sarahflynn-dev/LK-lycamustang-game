{{-- What a user needs before they can start a mission or storyline --}}
@if ($object->prerequisites->count())
    <ul class="list-unstyled">
        @foreach ($object->prerequisites as $prerequisite)
            @php
                $isMet = Auth::check() && $prerequisite->isMetBy(Auth::user());
            @endphp
            <li>
                @if (Auth::check())
                    <i class="fas fa-fw fa-{{ $isMet ? 'check text-success' : 'lock text-muted' }} mr-1" aria-hidden="true"></i>
                    <span class="sr-only">{{ $isMet ? 'Done:' : 'Still needed:' }}</span>
                @endif
                {!! $prerequisite->describe(Auth::user(), $isMet) !!}
            </li>
        @endforeach
    </ul>
@endif
