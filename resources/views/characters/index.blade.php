@extends('home.layout')

@section('home-title')
    My Characters
@endsection

@section('home-content')
    {!! breadcrumbs(['My Characters' => 'characters']) !!}

    <h1>
        My Characters
        @if ($isOpen && (!$limit || $characters->count() < $limit))
            <a href="{{ url('characters/create') }}" class="btn btn-primary float-right"><i class="fas fa-plus"></i> Create Character</a>
            <a href="{{ url('character-creator') }}" class="btn btn-outline-primary float-right mr-2"><i class="fas fa-palette"></i> Character Creator</a>
        @endif
    </h1>

    <p>
        Your human characters, shown to everyone else as Handlers. Please read the <a href="{{ url('info/character-rules') }}">Character Rules</a> first.
        @if ($limit)
            You have {{ $characters->count() }} of {{ $limit }}.
        @endif
        @if (!$isOpen)
            New characters are closed at the moment.
        @endif
        @if ($characters->count() > 1)
            Drag and drop to rearrange them.
        @endif
    </p>

    @if ($characters->count())
        @include('characters._grid', ['id' => 'sortable'])
        @if ($characters->count() > 1)
            {!! Form::open(['url' => 'characters/sort', 'class' => 'text-right']) !!}
            {!! Form::hidden('sort', $characters->pluck('id')->implode(','), ['id' => 'sortableOrder']) !!}
            {!! Form::submit('Save Order', ['class' => 'btn btn-primary']) !!}
            {!! Form::close() !!}
        @endif
    @else
        <p>You don't have any characters yet.</p>
    @endif
@endsection

@section('scripts')
    @parent
    @if ($characters->count() > 1)
        <script>
            $(document).ready(function() {
                $('#sortable').sortable({
                    stop: function() {
                        $('#sortableOrder').val($(this).sortable('toArray', {
                            attribute: 'data-id'
                        }));
                    }
                }).disableSelection();
            });
        </script>
    @endif
@endsection
