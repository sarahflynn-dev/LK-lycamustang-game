@extends('mustang.layout', ['isGeno' => false])

@section('profile-title')
    {{ $mustang->fullName }}'s Lineage
@endsection

@section('meta-img')
    {{ $mustang->image->thumbnailUrl }}
@endsection

@section('profile-content')
    {!! breadcrumbs([
        $mustang->category->masterlist_sub_id ? $mustang->category->sublist->name . ' Masterlist' : 'Discovered Mustangs' => $mustang->category->masterlist_sub_id ? 'sublist/' . $mustang->category->sublist->key : 'masterlist',
        $mustang->fullName => $mustang->url,
        'Lineage' => $mustang->url . '/lineage',
    ]) !!}

    @include('mustang._header', ['mustang' => $mustang])

    <h2>Lineage</h2>
    <div class="mb-4">
        @include('mustang._tab_lineage')
    </div>

    @foreach ($descendants as $type => $group)
        <h2>{{ $group['title'] }}</h2>
        @if ($group['total'])
            @include('mustang._descendant_grid', ['mustangs' => $group['mustangs']])
            @if ($group['total'] > count($group['mustangs']))
                <div class="text-right mb-3"><a href="{{ $mustang->url . '/' . $type }}">View all {{ $group['total'] }}</a></div>
            @endif
        @else
            <p>No {{ strtolower($group['title']) }} yet.</p>
        @endif
    @endforeach
@endsection

@section('scripts')
    @parent
    @include('mustang._image_js', ['mustang' => $mustang])
@endsection
