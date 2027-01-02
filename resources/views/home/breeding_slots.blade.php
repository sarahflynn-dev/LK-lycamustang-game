@extends('home.layout')

@section('home-title')
    Breeding Slots
@endsection

@section('home-content')
    {!! breadcrumbs(['Breeding Slots' => 'breeding-slots']) !!}

    <h1>Breeding Slots</h1>
    <p>Each slot lets you breed with that mustang once, and it's yours until you use it. To give away one of your own mustang's slots, go to its Breeding Slots page or add it to a <a href="{{ url('trades/create') }}">trade</a>.</p>

    @foreach ($groups as $title => $slots)
        <h2 class="h4">{{ $title }}</h2>
        <div class="mb-4">
            @forelse ($slots as $slot)
                @include('mustang._breeding_slot', ['slot' => $slot, 'showHorse' => true])
            @empty
                <p>None.</p>
            @endforelse
        </div>
    @endforeach
@endsection

@section('scripts')
    @parent
    <script>
        $('.slot-user').selectize();
    </script>
@endsection
