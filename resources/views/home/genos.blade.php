@extends('home.layout')

@section('home-title')
    My Genos
@endsection

@section('home-content')
    {!! breadcrumbs(['Mustangs' => 'mustangs', 'My Genos' => 'genos']) !!}

    <h1>
        My Genos
    </h1>

    <p>This is a list of Genos you own - click on a Geno to view details about it. Genos can be submitted for design approval from their respective pages.</p>
    <div class="row">
        @foreach ($slots as $slot)
            <div class="col-md-3 col-6 text-center mb-2">
                <div>
                    <a href="{{ $slot->url }}"><img src="{{ $slot->image->thumbnailUrl }}" class="img-thumbnail mustang-thumb" alt="Thumbnail for {{ $slot->fullName }}" /></a>
                </div>
                <div class="mt-1 h5">
                    {!! $slot->displayName !!}
                </div>
            </div>
        @endforeach
    </div>
@endsection
