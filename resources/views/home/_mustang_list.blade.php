<div id="sortable" class="row sortable">
    @foreach ($mustangs as $mustang)
        <div class="col-md-3 col-6 text-center mb-2" data-id="{{ $mustang->id }}">
            <div>
                <a href="{{ $mustang->url }}"><img src="{{ $mustang->image->thumbnailUrl }}" class="img-thumbnail mustang-thumb" {!! $mustang->backdrop !!} alt="Thumbnail for {{ $mustang->fullName }}" /></a>
            </div>
            <div class="mt-1 h5">
                @if (Auth::user()->settings->selected_mustang_id == $mustang->id)
                    <i class="fas fa-star text-warning" data-toggle="tooltip" title="Featured on your profile"></i>
                @endif
                {!! $mustang->displayName !!}
            </div>
        </div>
    @endforeach
</div>
{!! Form::open(['url' => 'mustangs/sort', 'class' => 'text-right']) !!}
{!! Form::hidden('sort', null, ['id' => 'sortableOrder']) !!}
{!! Form::submit('Save Order', ['class' => 'btn btn-primary']) !!}
{!! Form::close() !!}

{{-- Selected Character extension --}}
@if ($mustangs->where('is_visible', 1)->count())
    <h3 class="mt-4">Featured Mustang</h3>
    <p>Choose a mustang to feature on <a href="{{ Auth::user()->url }}">your profile</a>.</p>
    {!! Form::open(['url' => 'mustangs/select', 'class' => 'form-inline justify-content-end']) !!}
    {!! Form::select('mustang_id', $mustangs->where('is_visible', 1)->pluck('fullName', 'id'), Auth::user()->settings->selected_mustang_id, ['class' => 'form-control mr-2 mb-2', 'placeholder' => 'None', 'aria-label' => 'Featured mustang']) !!}
    {!! Form::submit('Save', ['class' => 'btn btn-primary mb-2']) !!}
    {!! Form::close() !!}
@endif

@section('scripts')
    @parent
    <script>
        $(document).ready(function() {
            $("#sortable").sortable({
                mustangs: '.sort-item',
                placeholder: "sortable-placeholder col-md-3 col-6",
                stop: function(event, ui) {
                    $('#sortableOrder').val($(this).sortable("toArray", {
                        attribute: "data-id"
                    }));
                },
                create: function() {
                    $('#sortableOrder').val($(this).sortable("toArray", {
                        attribute: "data-id"
                    }));
                }
            });
            $("#sortable").disableSelection();
        });
    </script>
@endsection
