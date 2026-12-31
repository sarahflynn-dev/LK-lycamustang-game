@extends('home.layout')

@section('home-title')
    My Genos
@endsection

@section('home-content')
    {!! breadcrumbs(['Mustangs' => 'mustangs', 'My Genos' => 'genos']) !!}

    <h1>
        My Genos
    </h1>

    <p>All your undesigned genos awaiting designs or ready for edits in the <a href="{{ url('mustangs/genos/studio') }}">Gene Studio</a>.</p>
    @if ($slots->isEmpty())
        <p>You don't have any Genos.</p>
    @endif
    <div class="row">
        @foreach ($slots as $slot)
            <div class="col-lg-4 col-md-6 mb-3 d-flex">
                @include('mustang.geno._info_card', ['geno' => $slot, 'iconLabels' => true])
            </div>
        @endforeach
    </div>
@endsection
