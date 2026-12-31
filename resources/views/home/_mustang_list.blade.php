<p>Horses do better with all four kinds of care every day: after {{ \App\Helpers\Game::setting('care_streak_days') }} days in a row, training works more often. They never get sick or leave if you miss a day. Drag the arrows to rearrange them.</p>

<div id="sortable" class="horse-cards">
    @foreach ($mustangs as $mustang)
        <div class="card horse-card" id="horse-{{ $mustang->id }}" data-id="{{ $mustang->id }}">
            @include('home._horse_card')
        </div>
    @endforeach
</div>
<div class="sr-only" id="horseStatus" role="status"></div>
@if ($mustangs->count() > 1)
    {!! Form::open(['url' => 'mustangs/sort', 'class' => 'text-right']) !!}
    {!! Form::hidden('sort', $mustangs->pluck('id')->implode(','), ['id' => 'sortableOrder']) !!}
    {!! Form::submit('Save Order', ['class' => 'btn btn-primary']) !!}
    {!! Form::close() !!}
@endif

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
            $('#sortable').sortable({
                items: '.horse-card',
                handle: '.horse-handle',
                tolerance: 'pointer',
                stop: function() {
                    $('#sortableOrder').val($(this).sortable('toArray', {
                        attribute: 'data-id'
                    }));
                }
            });

            // Care and training only redraw that horse's card. Each button's form also works on its own.
            $('#sortable').on('submit', '.horse-form', function(e) {
                e.preventDefault();
                var $card = $(this).closest('.horse-card');
                if ($card.data('busy')) return;
                var submitter = e.originalEvent && e.originalEvent.submitter;
                var data = $(this).serializeArray();
                if (submitter && submitter.name) data.push({
                    name: submitter.name,
                    value: submitter.value
                });
                var focus = submitter ? submitter.dataset.focus : null;
                $card.data('busy', true).addClass('is-busy');
                $.ajax({
                    // Not this.action: the care buttons are named "action"
                    url: $(this).attr('action'),
                    method: 'POST',
                    data: data,
                    dataType: 'json'
                }).done(function(result) {
                    if (result.html) $card.html(result.html);
                    show($card, result.error || result.message, Boolean(result.error));
                    if (focus) $card.find('[data-focus="' + focus + '"]:enabled').trigger('focus');
                }).fail(function() {
                    show($card, 'That didn\'t go through. Please reload the page and try again.', true);
                }).always(function() {
                    $card.data('busy', false).removeClass('is-busy');
                });
            });

            function show($card, text, isError) {
                $card.find('.horse-result').text(text).toggleClass('text-danger', isError).toggleClass('text-success', !isError);
                $('#horseStatus').text(text);
            }
        });
    </script>
@endsection
