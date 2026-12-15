@extends('admin.story._layout')

@section('admin-title')
    Edit Story Route
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'Storylines' => 'admin/story/storylines', e($storyline->name) => $storyline->adminUrl, e($route->fullName) => $route->adminUrl]) !!}
    <h1>{{ $route->fullName }}</h1>

    {!! Form::open(['url' => 'admin/story/parts/routes/edit/' . $route->id, 'class' => 'mb-4']) !!}
    {!! Form::label('name', 'Route Name') !!}
    <div class="d-flex story-actions">
        {!! Form::text('name', $route->name, ['class' => 'form-control', 'maxlength' => 100, 'required']) !!}
        {!! Form::submit('Save', ['class' => 'btn btn-primary']) !!}
    </div>
    {!! Form::close() !!}

    <h2>What Comes Next</h2>
    <p>When the last episode ends, rules are checked from top to bottom and the first one that fits is used. Leave the last one on "Always", so every player has somewhere to go. Choices on a page can also lead straight to a route or ending.</p>
    @if (!$targets)
        <div class="alert alert-info">There's nothing for this route to lead to yet. Add an ending, another route or another chapter first.</div>
    @endif

    {!! Form::open(['url' => 'admin/story/routes/edit/' . $route->id]) !!}
    <div id="exitList">
        @foreach ($route->exits as $key => $exit)
            @include('admin.story._exit', ['key' => $key, 'exit' => $exit])
        @endforeach
    </div>
    <div class="d-flex justify-content-between mb-4">
        <button type="button" class="btn btn-secondary" id="addExit">Add Rule</button>
        {!! Form::submit('Save Rules', ['class' => 'btn btn-primary']) !!}
    </div>
    {!! Form::close() !!}
    <template id="exitTemplate">@include('admin.story._exit', ['key' => 'KEY', 'exit' => new \App\Models\Story\StoryExit()])</template>

    {!! Form::open(['url' => 'admin/story/parts/routes/delete/' . $route->id, 'data-confirm' => 'Delete this route with its episodes and pages? This can\'t be undone.', 'class' => 'text-right']) !!}
    {!! Form::submit('Delete Route', ['class' => 'btn btn-danger']) !!}
    {!! Form::close() !!}
@endsection

@section('scripts')
    @parent
    <script>
        $(function() {
            var $list = $('#exitList');
            var next = $list.children().length;

            function add() {
                $list.append($('#exitTemplate').html().replace(/KEY/g, next++));
                update();
            }

            // Rules are only needed when there are points to check
            function update() {
                $list.find('.exit-point').each(function() {
                    $(this).closest('.story-exit').find('.exit-rule').toggleClass('invisible', !this.value);
                });
            }
            $('#addExit').on('click', add);
            $list.on('change', '.exit-point', update);
            $list.on('click', '.remove-exit', function() {
                $(this).closest('.story-exit').remove();
            });
            $list.sortable({
                handle: '.handle',
                placeholder: 'sortable-placeholder',
                forcePlaceholderSize: true
            });
            $list.on('click', '.handle', function(e) {
                e.preventDefault();
            });
            next ? update() : add();
        });
    </script>
@endsection
