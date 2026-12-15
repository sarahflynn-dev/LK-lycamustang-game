@extends('home.layout')

@section('home-title')
    My Herd
@endsection

@section('home-content')
    {!! breadcrumbs(['My Herd' => 'mustangs']) !!}

    <div class="herd-title">
        <h1>{{ Auth::user()->herdName ?? 'My Herd' }}</h1>
        <div class="dropdown" id="herdNameEdit">
            <button type="button" class="btn btn-link" data-toggle="dropdown" data-boundary="viewport" aria-haspopup="true" aria-expanded="false" aria-label="Edit herd name" title="Edit herd name"><i class="fas fa-pencil-alt" aria-hidden="true"></i></button>
            <div class="dropdown-menu herd-popover">
                {!! Form::open(['url' => 'mustangs/herd']) !!}
                {!! Form::label('herd_name', 'Herd Name') !!}
                {!! Form::text('herd_name', Auth::user()->herdName, ['class' => 'form-control', 'maxlength' => 50, 'autocomplete' => 'off']) !!}
                <div class="text-right mt-2">
                    {!! Form::submit('Save Name', ['class' => 'btn btn-primary btn-sm']) !!}
                </div>
                {!! Form::close() !!}
            </div>
        </div>
    </div>

    <p>These are your wild mustangs. Drag and drop to rearrange them. Wild herds can't be bred.</p>

    @if ($mustangs->count())
        @include('home._mustang_list')
    @else
        <p>Your herd is empty.</p>
    @endif

    <h2>Open a Facility</h2>
    <p>To open a Facility, name it and link a piece of your art from the Facilities gallery. Your herd's name will be hidden while your Facility is open. You can close it again later.</p>
    @if (!$facilityGallery)
        <div class="alert alert-secondary">Facilities can't be opened yet. Staff haven't chosen the Facilities gallery.</div>
    @elseif ($facilityChoices->isEmpty())
        <div class="alert alert-secondary">
            You don't have any art in the <a href="{{ $facilityGallery->url }}">{{ $facilityGallery->name }}</a> gallery yet. Once a piece you submitted or collaborated on is accepted there, you can open a Facility.
        </div>
        <button type="button" class="btn btn-primary" disabled>Open a Facility</button>
    @else
        {!! Form::open(['url' => 'mustangs/facility']) !!}
        {!! Form::hidden('open', 1) !!}
        @include('home._facility_form')
        {!! Form::submit('Open a Facility', ['class' => 'btn btn-primary']) !!}
        {!! Form::close() !!}
    @endif
@endsection

@section('scripts')
    @parent
    <script>
        $(document).ready(function() {
            $('#herdNameEdit').on('shown.bs.dropdown', function() {
                var input = document.getElementById('herd_name');
                input.focus({
                    preventScroll: true
                });
                input.select();
            });
        });
    </script>
@endsection
