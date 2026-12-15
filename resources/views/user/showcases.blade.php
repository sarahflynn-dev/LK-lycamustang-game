@extends('user.layout')

@section('profile-title')
    {{ $user->name }}'s {{ ucfirst(__('showcase.showcases')) }}
@endsection

@section('profile-content')
    {!! breadcrumbs(['Users' => 'users', $user->name => $user->url, ucfirst(__('showcase.showcases')) => $user->url . '/' . __('showcase.showcases')]) !!}

    <h1>{!! $user->displayName !!}'s {{ ucfirst(__('showcase.showcases')) }}</h1>

    @if ($showcases->count())
        <div class="row">
            @foreach ($showcases as $showcase)
                @include('home.showcases._card', ['showOwner' => false])
            @endforeach
        </div>
    @else
        <p class="text-muted">No {{ __('showcase.showcases') }} yet.</p>
    @endif
@endsection
