@extends('admin.story._layout')

@section('admin-title')
    Story Effects
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'Effects' => 'admin/story/effects']) !!}
    <h1>Effects</h1>
    <p>Effects cover the background and sprites, but stay behind the dialogue. Pages turn them on or off. Upload an image to make your own, or copy a built-in one to change its color, amount and speed.</p>

    <div class="text-right mb-3"><a class="btn btn-primary" href="{{ url('admin/story/effects/create') }}"><i class="fas fa-plus"></i> Add an Image Effect</a></div>

    <table class="table table-sm">
        <thead>
            <tr>
                <th>Name</th>
                <th>Type</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($effects as $effect)
                <tr>
                    <td>
                        <span class="story-swatch" style="background-color: {{ $effect->type == 'image' ? 'transparent' : $effect->color }}"></span>
                        {{ $effect->name }}
                    </td>
                    <td>{{ $effect->type == 'image' ? 'Image, ' . $effect->motion : 'Built-in, ' . config('lorekeeper.story.effects.' . $effect->type . '.name') }}</td>
                    <td class="text-right">
                        @if ($effect->type != 'image')
                            <a class="btn btn-sm btn-secondary" href="{{ url('admin/story/effects/create?copy=' . $effect->id) }}">Copy</a>
                        @endif
                        <a class="btn btn-sm btn-primary" href="{{ url('admin/story/effects/edit/' . $effect->id) }}">Edit</a>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endsection
