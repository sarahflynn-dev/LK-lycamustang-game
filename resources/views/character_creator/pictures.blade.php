@extends('character_creator.layout')

@section('creator-title')
    My Pictures
@endsection

@section('creator-content')
    {!! breadcrumbs(['Character Creator' => 'character-creator', 'My Pictures' => 'character-creator/pictures']) !!}

    <h1>My Pictures</h1>
    <p>Pictures you've saved in the Character Creator. Use one on a new character or swap it onto one you have. Your newest {{ \App\Models\CharacterCreator\CreatorResult::KEEP }} are kept; older ones are deleted, so download any you want to keep for good.</p>

    @if ($results->count())
        <div class="row">
            @foreach ($results as $result)
                <div class="col-md-6 mb-4" id="picture-{{ $result->id }}">
                    <div class="card h-100">
                        <div class="creator-stage creator-stage-sm">
                            <img src="{{ $result->imageUrl }}" alt="Character Creator picture" />
                        </div>
                        <div class="card-body">
                            <div class="small text-muted mb-2">
                                {!! $result->creator ? $result->creator->displayName : 'A deleted creator' !!}, {!! pretty_date($result->created_at) !!}
                            </div>
                            <a href="{{ $result->imageUrl }}" download="character-{{ $result->id }}.png" class="btn btn-sm btn-outline-primary mb-1"><i class="fas fa-download"></i> Download</a>
                            <a href="{{ url('characters/create?creator_result=' . $result->id) }}" class="btn btn-sm btn-primary mb-1"><i class="fas fa-plus"></i> New Character</a>
                            @if ($characters->count())
                                <div class="input-group input-group-sm mt-1">
                                    {!! Form::select('character', $characters, null, ['class' => 'form-control creator-use-character', 'aria-label' => 'Character']) !!}
                                    <div class="input-group-append">
                                        <a href="#" class="btn btn-outline-primary creator-use-button" data-result="{{ $result->id }}">Use on Character</a>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <p class="text-muted">You haven't saved any pictures yet. <a href="{{ url('character-creator') }}">Try a creator.</a></p>
    @endif
@endsection

@section('scripts')
    @parent
    <script>
        $('.creator-use-button').on('click', function(e) {
            e.preventDefault();
            var character = $(this).closest('.input-group').find('.creator-use-character').val();
            window.location = "{{ url('characters/edit') }}/" + character + "?creator_result=" + $(this).data('result');
        });
    </script>
@endsection
