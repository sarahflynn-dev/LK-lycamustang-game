<div id="sortable" class="row sortable">
    @foreach ($mustangs as $mustang)
        <div class="col-md-3 col-6 text-center mb-2" data-id="{{ $mustang->id }}">
            <div>
                <a href="{{ $mustang->url }}"><img src="{{ $mustang->image->thumbnailUrl }}" class="img-thumbnail mustang-thumb" {!! $mustang->backdrop !!} alt="Thumbnail for {{ $mustang->fullName }}" /></a>
            </div>
            <div class="mt-1 h5">
                {!! $mustang->displayName !!}
            </div>
        </div>
    @endforeach
</div>
{!! Form::open(['url' => 'mustangs/sort', 'class' => 'text-right']) !!}
{!! Form::hidden('sort', null, ['id' => 'sortableOrder']) !!}
{!! Form::submit('Save Order', ['class' => 'btn btn-primary']) !!}
{!! Form::close() !!}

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
