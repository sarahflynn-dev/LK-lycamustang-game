<script>
    $(document).ready(function() {
        var $addMustang = $('#addMustang');
        var $components = $('#mustangComponents');
        var $mustangs = $('#mustangs');
        var count = 0;

        $('#mustangs .submission-mustang').each(function(index) {
            attachListeners($(this));
        });

        $addMustang.on('click', function(e) {
            e.preventDefault();
            $clone = $components.find('.submission-mustang').clone();
            attachListeners($clone);
            $mustangs.append($clone);
            $clone.find('.mustang-code').selectize();
            count++;
        });

        function attachListeners(node) {
            node.find('.mustang-code').on('change', function(e) {
                var $parent = $(this).parent().parent().parent().parent();
                $parent.find('.mustang-image-loaded').load('{{ url('gallery/submit/mustang') }}/' + $(this).val(), function(response, status, xhr) {
                    $parent.find('.mustang-image-blank').addClass('hide');
                    $parent.find('.mustang-image-loaded').removeClass('hide');
                    $parent.find('.mustang-rewards').removeClass('hide');
                });
            });
            node.find('.remove-mustang').on('click', function(e) {
                e.preventDefault();
                $(this).parent().parent().parent().remove();
            });
        }

    });
</script>
