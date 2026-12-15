@extends('admin.story._layout')

@section('admin-title')
    {{ $storyline->id ? 'Edit' : 'Create' }} Storyline
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'Storylines' => 'admin/story/storylines', $storyline->id ? e($storyline->name) : 'Create Storyline' => 'admin/story/storylines']) !!}
    <h1>
        {{ $storyline->id ? $storyline->name : 'Create Storyline' }}
    </h1>

    @if ($storyline->id)
        <div class="d-flex flex-wrap align-items-center story-actions mb-4">
            <span class="badge {{ $storyline->is_published ? 'badge-success' : 'badge-secondary' }}">{{ $storyline->is_published ? 'Published' : 'Draft' }}</span>
            <a class="btn btn-secondary" href="{{ url('admin/story/preview/' . $storyline->id) }}"><i class="fas fa-play mr-1"></i> Preview</a>
            @if ($storyline->is_published)
                <a class="btn btn-secondary" href="{{ $storyline->url }}">View Page</a>
            @endif
            {!! Form::open(['url' => 'admin/story/storylines/publish/' . $storyline->id]) !!}
            {!! Form::hidden('is_published', $storyline->is_published ? 0 : 1) !!}
            {!! Form::submit($storyline->is_published ? 'Hide from Players' : 'Publish', ['class' => 'btn btn-primary']) !!}
            {!! Form::close() !!}
        </div>

        <h2>Story Check</h2>
        @if (!$check['errors'] && !$check['warnings'])
            <div class="alert alert-success">Everything looks good.</div>
        @endif
        @if ($check['errors'])
            <div class="alert alert-danger">
                <strong>Fix {{ count($check['errors']) == 1 ? 'this' : 'these' }} before publishing</strong>
                <ul class="mb-0">
                    @foreach ($check['errors'] as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        @if ($check['warnings'])
            <div class="alert alert-warning">
                <strong>Worth a look</strong>
                <ul class="mb-0">
                    @foreach ($check['warnings'] as $warning)
                        <li>{{ $warning }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <h2>Chapters</h2>
        <p>Players start on the first route of the first chapter. Episodes in a route play in order, and then the route leads somewhere else: another route, or an ending.</p>
        <div class="story-sort" data-type="chapters">
            @foreach ($storyline->chapters as $chapter)
                <div class="card mb-3" data-id="{{ $chapter->id }}">
                    <div class="card-body">
                        <div class="d-flex align-items-center mb-2">
                            <a class="fas fa-arrows-alt-v handle mr-3" href="#" aria-label="Drag to reorder"></a>
                            <h3 class="mb-0 flex-grow-1">{{ $chapter->name }}</h3>
                            <a data-toggle="collapse" href="#chapter{{ $chapter->id }}" role="button" aria-expanded="false">Edit</a>
                        </div>
                        <div class="collapse" id="chapter{{ $chapter->id }}">
                            <div class="d-flex flex-wrap story-actions mb-3">
                                {!! Form::open(['url' => 'admin/story/parts/chapters/edit/' . $chapter->id, 'class' => 'd-flex flex-grow-1 story-actions']) !!}
                                <input type="text" name="name" value="{{ $chapter->name }}" class="form-control" maxlength="100" required aria-label="Chapter name">
                                {!! Form::submit('Rename', ['class' => 'btn btn-primary']) !!}
                                {!! Form::close() !!}
                                {!! Form::open(['url' => 'admin/story/parts/chapters/delete/' . $chapter->id, 'data-confirm' => 'Delete this chapter with its routes, episodes and pages? This can\'t be undone.']) !!}
                                {!! Form::submit('Delete', ['class' => 'btn btn-danger']) !!}
                                {!! Form::close() !!}
                            </div>
                        </div>

                        <div class="story-sort" data-type="routes">
                            @foreach ($chapter->routes as $route)
                                <div class="story-route" data-id="{{ $route->id }}">
                                    <div class="d-flex align-items-center">
                                        <a class="fas fa-arrows-alt-v handle mr-3" href="#" aria-label="Drag to reorder"></a>
                                        <h5 class="mb-0 flex-grow-1">{{ $route->name }} <small class="text-muted">route</small></h5>
                                        <a href="{{ $route->adminUrl }}">Edit</a>
                                    </div>
                                    <ul class="list-unstyled story-sort my-2" data-type="episodes">
                                        @foreach ($route->episodes as $episode)
                                            <li class="d-flex align-items-center" data-id="{{ $episode->id }}">
                                                <a class="fas fa-arrows-alt-v handle mr-3" href="#" aria-label="Drag to reorder"></a>
                                                <a class="flex-grow-1" href="{{ $episode->adminUrl }}">{{ $episode->name }}</a>
                                                <small class="mr-2">{{ $episode->pages_count }} {{ Str::plural('page', $episode->pages_count) }}</small>
                                                <span class="badge {{ $episode->is_published ? 'badge-success' : 'badge-secondary' }}">{{ $episode->is_published ? 'Published' : 'Draft' }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                    {!! Form::open(['url' => 'admin/story/parts/episodes/add/' . $route->id, 'class' => 'd-flex story-actions']) !!}
                                    <input type="text" name="name" class="form-control form-control-sm" maxlength="100" required placeholder="Episode {{ $route->episodes->count() + 1 }}" aria-label="New episode name">
                                    {!! Form::submit('Add Episode', ['class' => 'btn btn-sm btn-secondary']) !!}
                                    {!! Form::close() !!}
                                    <div class="mt-2">
                                        <small>
                                            @forelse ($route->exits as $exit)
                                                <span class="d-block">
                                                    <i class="fas fa-arrow-right mr-1"></i>
                                                    @if ($exit->point_id)
                                                        If {{ $pointNames[$exit->point_id] ?? '?' }} {{ config('lorekeeper.story.operators')[$exit->operator] }} {{ $exit->value }}:
                                                    @elseif ($route->exits->count() > 1)
                                                        Otherwise:
                                                    @endif
                                                    {{ $exit->target_type == 'ending' ? 'Ending: ' . ($storyline->endings->firstWhere('id', $exit->target_id)->name ?? '?') : $routeNames[$exit->target_id] ?? '?' }}
                                                </span>
                                            @empty
                                                <i class="fas fa-arrow-right mr-1"></i> Doesn't lead anywhere yet. <a href="{{ $route->adminUrl }}">Choose what comes next</a>
                                            @endforelse
                                        </small>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        {!! Form::open(['url' => 'admin/story/parts/routes/add/' . $chapter->id, 'class' => 'd-flex story-actions mt-3']) !!}
                        <input type="text" name="name" class="form-control form-control-sm" maxlength="100" required placeholder="New route" aria-label="New route name">
                        {!! Form::submit('Add Route', ['class' => 'btn btn-sm btn-secondary']) !!}
                        {!! Form::close() !!}
                    </div>
                </div>
            @endforeach
        </div>
        {!! Form::open(['url' => 'admin/story/parts/chapters/add/' . $storyline->id, 'class' => 'd-flex story-actions mb-4']) !!}
        <input type="text" name="name" class="form-control" maxlength="100" required placeholder="Chapter {{ $storyline->chapters->count() + 1 }}" aria-label="New chapter name">
        {!! Form::submit('Add Chapter', ['class' => 'btn btn-primary']) !!}
        {!! Form::close() !!}

        <h2>Endings</h2>
        <p>Players get an ending's rewards the first time they reach it. They can replay the storyline as often as they like.</p>
        <table class="table table-sm">
            <tbody class="sortable story-sort" data-type="endings">
                @foreach ($storyline->endings as $ending)
                    <tr data-id="{{ $ending->id }}">
                        <td>
                            <a class="fas fa-arrows-alt-v handle mr-3" href="#" aria-label="Drag to reorder"></a>
                            <a href="{{ $ending->adminUrl }}">{{ $ending->name }}</a>
                        </td>
                        <td>{{ $ending->rewards->filter(fn($reward) => $reward->reward)->map(fn($reward) => $reward->quantity . ' ' . $reward->reward->name)->implode(', ') ?: 'No rewards' }}</td>
                        <td class="text-right"><a class="btn btn-sm btn-primary" href="{{ $ending->adminUrl }}">Edit</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        {!! Form::open(['url' => 'admin/story/parts/endings/add/' . $storyline->id, 'class' => 'd-flex story-actions mb-4']) !!}
        <input type="text" name="name" class="form-control" maxlength="100" required placeholder="New ending" aria-label="New ending name">
        {!! Form::submit('Add Ending', ['class' => 'btn btn-primary']) !!}
        {!! Form::close() !!}

        <h2>Details</h2>
    @endif

    {!! Form::model($storyline, ['url' => 'admin/story/storylines/' . ($storyline->id ? 'edit/' . $storyline->id : 'create'), 'files' => true]) !!}
    <div class="form-group">
        {!! Form::label('name', 'Name') !!}
        {!! Form::text('name', null, ['class' => 'form-control', 'maxlength' => 100, 'required']) !!}
    </div>
    <div class="form-group">
        {!! Form::label('summary', 'Summary (Optional)') !!} {!! add_help('A sentence or two, shown in the list of storylines.') !!}
        {!! Form::textarea('summary', null, ['class' => 'form-control', 'rows' => 2, 'maxlength' => 500]) !!}
    </div>
    @if ($storyline->image_hash)
        <img class="story-cover-thumb mb-2" src="{{ $storyline->imageUrl }}" alt="Current cover" />
        <div class="custom-control custom-checkbox mb-2">
            {!! Form::checkbox('remove_image', 1, false, ['class' => 'custom-control-input', 'id' => 'remove_image']) !!}
            {!! Form::label('remove_image', 'Remove cover', ['class' => 'custom-control-label']) !!}
        </div>
    @endif
    @include('admin.story._file', ['name' => 'image', 'label' => 'Cover (Optional)', 'help' => 'A wide image, such as 1280 x 720. Up to 10MB.'])
    <div class="form-group">
        {!! Form::label('description', 'Description (Optional)') !!} {!! add_help('Shown on the storyline\'s own page.') !!}
        {!! Form::textarea('description', null, ['class' => 'form-control wysiwyg']) !!}
    </div>

    @include('widgets._prerequisite_select', ['object' => $storyline, 'help' => 'What a player needs before they can start this storyline. Anyone who has already started keeps their place.'])

    @if ($storyline->id)
        <h3>Points</h3>
        <p>Points count what players choose, such as Trust or Courage. Choices add to them, and routes and choices can depend on them. Players never see them.</p>
        <div id="pointList">
            @foreach ($storyline->points as $key => $point)
                <div class="d-flex story-actions mb-2 point-row">
                    <input type="hidden" name="points[{{ $key }}][id]" value="{{ $point->id }}">
                    <input type="text" name="points[{{ $key }}][name]" value="{{ $point->name }}" class="form-control" maxlength="50" placeholder="Trust" aria-label="Name">
                    <input type="number" name="points[{{ $key }}][start]" value="{{ $point->start }}" class="form-control" aria-label="Starts at" title="Starts at">
                    <button type="button" class="btn btn-danger remove-point">Remove</button>
                </div>
            @endforeach
        </div>
        <button type="button" class="btn btn-secondary mb-3" id="addPoint">Add Points</button>
    @endif
    <div class="text-right mb-4">{!! Form::submit($storyline->id ? 'Save Details' : 'Create', ['class' => 'btn btn-primary']) !!}</div>
    {!! Form::close() !!}

    @if ($storyline->id)
        {!! Form::open(['url' => 'admin/story/storylines/delete/' . $storyline->id, 'data-confirm' => 'Delete this whole storyline? This can\'t be undone.', 'class' => 'text-right']) !!}
        {!! Form::submit('Delete Storyline', ['class' => 'btn btn-danger']) !!}
        {!! Form::close() !!}
    @endif
@endsection

@section('scripts')
    @parent
    <script>
        $(function() {
            var next = $('.point-row').length;
            $('#addPoint').on('click', function() {
                $('#pointList').append('<div class="d-flex story-actions mb-2 point-row">' +
                    '<input type="text" name="points[' + next + '][name]" class="form-control" maxlength="50" placeholder="Trust" aria-label="Name">' +
                    '<input type="number" name="points[' + next + '][start]" value="0" class="form-control" aria-label="Starts at" title="Starts at">' +
                    '<button type="button" class="btn btn-danger remove-point">Remove</button></div>');
                next++;
                $('#pointList input[type=text]').last().focus();
            });
            $('#pointList').on('click', '.remove-point', function() {
                $(this).parent().remove();
            });
        });
    </script>
@endsection
