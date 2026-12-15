@extends('admin.story._layout')

@section('admin-title')
    Preview Storyline
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'Storylines' => 'admin/story/storylines', e($storyline->name) => $storyline->adminUrl, 'Preview' => 'admin/story/preview/' . $storyline->id]) !!}
    <h1>Preview</h1>
    <p>Nothing is saved, collected or given here, and drafts are included. Points are shown below the story.</p>

    @include('story._player', [
        'playUrl' => url('admin/story/preview/' . $storyline->id . '/play' . ($page ? '?page=' . $page->id : '')),
        'advanceUrl' => url('admin/story/preview/' . $storyline->id . '/advance'),
        'logUrl' => url('admin/story/preview/' . $storyline->id . '/log'),
        'exitUrl' => $page ? $page->adminUrl : $storyline->adminUrl,
        'startLabel' => 'Start Preview',
    ])
    <div class="d-flex flex-wrap justify-content-between story-actions mt-3">
        <div id="storyPoints"></div>
        <a href="{{ $page ? $page->adminUrl : $storyline->adminUrl }}">Back to editing</a>
    </div>
@endsection
