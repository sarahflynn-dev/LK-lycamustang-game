@extends('mustang.layout', ['isGeno' => false])

@section('profile-title')
    {{ $mustang->fullName }}'s {{ $title }}
@endsection

@section('meta-img')
    {{ $mustang->image->thumbnailUrl }}
@endsection

@section('profile-content')
    {!! breadcrumbs([
        $mustang->category->masterlist_sub_id ? $mustang->category->sublist->name . ' Masterlist' : 'Discovered Mustangs' => $mustang->category->masterlist_sub_id ? 'sublist/' . $mustang->category->sublist->key : 'masterlist',
        $mustang->fullName => $mustang->url,
        'Lineage' => $mustang->url . '/lineage',
        $title => $mustang->url . '/' . $type,
    ]) !!}

    @include('mustang._header', ['mustang' => $mustang])

    <h2>{{ $title }}</h2>
    @if (count($mustangs))
        {!! $mustangs->render() !!}
        @include('mustang._descendant_grid')
        {!! $mustangs->render() !!}
        <div class="text-center mt-4 small text-muted">{{ $mustangs->total() }} result{{ $mustangs->total() == 1 ? '' : 's' }} found.</div>
    @else
        <p>No {{ strtolower($title) }} yet.</p>
    @endif
@endsection
