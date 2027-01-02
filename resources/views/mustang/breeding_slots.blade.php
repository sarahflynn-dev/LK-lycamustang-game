@extends('mustang.layout', ['isGeno' => false])

@section('profile-title')
    {{ $mustang->fullName }}'s Breeding Slots
@endsection

@section('meta-img')
    {{ $mustang->image->thumbnailUrl }}
@endsection

@section('profile-content')
    {!! breadcrumbs([
        $mustang->category->masterlist_sub_id ? $mustang->category->sublist->name . ' Masterlist' : 'Discovered Mustangs' => $mustang->category->masterlist_sub_id ? 'sublist/' . $mustang->category->sublist->key : 'masterlist',
        $mustang->fullName => $mustang->url,
        'Breeding Slots' => $mustang->url . '/breeding-slots',
    ]) !!}

    @include('mustang._header', ['mustang' => $mustang])

    <h2>Breeding Slots</h2>
    @if ($mustang->isGroupHorse)
        <p>Group Horses have no breeding limit. Each breeding uses up an item instead.</p>
    @else
        <p><strong>{{ $free }} of {{ $total }}</strong> free this month. They refresh on the 1st.</p>

        @if (Auth::check() && Auth::user()->id == $mustang->user_id)
            <div class="card mb-3">
                <div class="card-body">
                    <h3 class="h5">Reserve a Slot</h3>
                    @if (!$free)
                        <p class="mb-0">There are no free slots left this month.</p>
                    @elseif ($mustang->trade_id)
                        <p class="mb-0">This mustang is in a trade, so its slots can't be reserved.</p>
                    @else
                        <p class="small text-muted">Gift or sell a slot to another user so they can breed with this mustang. You can unlink it until they accept. You don't need to reserve slots for yourself.</p>
                        @include('mustang._breeding_slot_form', ['url' => $mustang->url . '/breeding-slots', 'button' => 'Reserve Slot', 'key' => 'new'])
                    @endif
                </div>
            </div>
        @endif

        <h3 class="h5">Reserved Slots</h3>
        @forelse ($slots as $slot)
            @include('mustang._breeding_slot', ['slot' => $slot])
        @empty
            <p>No slots are reserved.</p>
        @endforelse
    @endif
@endsection

@section('scripts')
    @parent
    <script>
        $('.slot-user').selectize();
    </script>
@endsection
