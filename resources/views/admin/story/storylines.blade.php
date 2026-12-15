@extends('admin.story._layout')

@section('admin-title')
    Storylines
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'Storylines' => 'admin/story/storylines']) !!}
    <h1>Storylines</h1>
    <p>Each storyline is made of chapters, routes, episodes and pages, and finishes at one of its endings. Players see published storylines in this order. Drag to change it.</p>

    <div class="text-right mb-3"><a class="btn btn-primary" href="{{ url('admin/story/storylines/create') }}"><i class="fas fa-plus"></i> Create Storyline</a></div>

    @if ($storylines->count())
        <table class="table table-sm">
            <thead>
                <tr>
                    <th>Storyline</th>
                    <th>Chapters</th>
                    <th>Endings</th>
                    <th>Times Played</th>
                    <th></th>
                </tr>
            </thead>
            <tbody class="sortable story-sort" data-type="storylines">
                @foreach ($storylines as $storyline)
                    <tr data-id="{{ $storyline->id }}">
                        <td>
                            <a class="fas fa-arrows-alt-v handle mr-3" href="#" aria-label="Drag to reorder"></a>
                            <a href="{{ $storyline->adminUrl }}">{{ $storyline->name }}</a>
                            <span class="badge {{ $storyline->is_published ? 'badge-success' : 'badge-secondary' }} ml-1">{{ $storyline->is_published ? 'Published' : 'Draft' }}</span>
                        </td>
                        <td>{{ $storyline->chapters_count }}</td>
                        <td>{{ $storyline->endings_count }}</td>
                        <td>{{ $storyline->playthroughs_count }}</td>
                        <td class="text-right"><a href="{{ $storyline->adminUrl }}" class="btn btn-sm btn-primary">Edit</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p>There are no storylines yet.</p>
    @endif
@endsection
