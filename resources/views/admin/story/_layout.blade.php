@extends('admin.layout')

@section('scripts')
    @parent
    @include('story._assets')
    <script>
        $(function() {
            // Anything that can't be undone
            $('[data-confirm]').on('submit', function(e) {
                if (!confirm($(this).data('confirm'))) e.preventDefault();
            });

            // Lists that save their order as soon as something is dropped
            $('.story-sort').each(function() {
                var $list = $(this);
                $list.sortable({
                    items: '> [data-id]',
                    handle: '.handle',
                    placeholder: 'sortable-placeholder',
                    forcePlaceholderSize: true,
                    update: function() {
                        $.post('{{ url('admin/story/sort') }}/' + $list.data('type'), {
                            _token: '{{ csrf_token() }}',
                            ids: $list.sortable('toArray', {
                                attribute: 'data-id'
                            })
                        }).fail(function(xhr) {
                            alert((xhr.responseJSON && xhr.responseJSON.error) || 'The new order couldn\'t be saved. Please refresh and try again.');
                        });
                    }
                });
            });
            $('.story-sort .handle').on('click', function(e) {
                e.preventDefault();
            });
        });
    </script>
@endsection
