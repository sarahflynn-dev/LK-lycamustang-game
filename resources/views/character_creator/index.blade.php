@extends('character_creator.layout')

@section('creator-content')
    {!! breadcrumbs(['Character Creator' => 'character-creator']) !!}

    <h1>Character Creator</h1>
    <p>Pick parts and colours to build a picture of your character. Saved pictures can be used as a character's picture on the site.</p>

    @if ($creators->count())
        <div class="row">
            @foreach ($creators as $creator)
                <div class="col-md-4 col-6 mb-4 text-center">
                    <a href="{{ $creator->url }}" class="creator-card-image">
                        @if ($creator->imageUrl)
                            <img src="{{ $creator->imageUrl }}" alt="{{ $creator->name }}" />
                        @else
                            <i class="fas fa-palette" aria-hidden="true"></i>
                        @endif
                    </a>
                    <div class="mt-2">
                        @if (!$creator->is_visible)
                            <i class="fas fa-eye-slash" data-toggle="tooltip" title="Hidden from members"></i>
                        @endif
                        <a href="{{ $creator->url }}" class="h5">{{ $creator->name }}</a>
                    </div>
                    @if ($creator->costDisplay)
                        <div class="small text-muted">Saving costs {!! $creator->costDisplay !!}</div>
                    @endif
                </div>
            @endforeach
        </div>
    @else
        <p class="text-muted">There aren't any creators yet.</p>
    @endif
@endsection
