<script>
    $(document).ready(function() {
        var $addMustang = $('#addMustang');
        var $components = $('#mustangComponents');
        var $mustangs = $('#mustangs');
        var count = 0;

        $('#mustangs .sales-mustang-entry').each(function(index) {
            attachListeners($(this));
        });

        $addMustang.on('click', function(e) {
            e.preventDefault();
            $clone = $components.find('.sales-mustang').clone();
            attachListeners($clone);
            $mustangs.append($clone);
            $clone.find('.mustang-code').selectize();
            count++;
        });

        function attachListeners(node) {
            node.find('.mustang-code').on('change', function(e) {
                var $parent = $(this).parent().parent().parent().parent();
                $parent.find('.mustang-image-loaded').load('{{ url('admin/sales/mustang') }}/' + $(this).val(), function(response, status, xhr) {
                    $parent.find('.mustang-image-blank').addClass('hide');
                    $parent.find('.mustang-image-loaded').removeClass('hide');
                    $parent.find('.mustang-details').removeClass('hide');
                });
            });
            node.find('.remove-mustang').on('click', function(e) {
                e.preventDefault();
                $(this).parent().parent().parent().remove();
            });
            attachSaleTypeListener(node.find('.mustang-sale-type'));
        }

        function attachSaleTypeListener(node) {
            node.on('change', function(e) {
                var val = $(this).val();
                var $cell = $(this).parent().parent().find('.saleType');

                $cell.children().addClass('hide');
                $cell.children().children().val(null);

                if (val == 'auction') {
                    $cell.children('.auctionOptions').addClass('show');
                    $cell.children('.auctionOptions').removeClass('hide');
                    $cell.children('.xtaOptions').addClass('show');
                    $cell.children('.xtaOptions').removeClass('hide');
                } else if (val == 'flatsale' || val == 'flaffle') {
                    $cell.children('.flatOptions').addClass('show');
                    $cell.children('.flatOptions').removeClass('hide');
                } else if (val == 'ota' || val == 'xta') {
                    $cell.children('.xtaOptions').addClass('show');
                    $cell.children('.xtaOptions').removeClass('hide');
                    $cell.children('.pwywOptions').addClass('show');
                    $cell.children('.pwywOptions').removeClass('hide');
                } else if (val == 'pwyw') {
                    $cell.children('.pwywOptions').addClass('show');
                    $cell.children('.pwywOptions').removeClass('hide');
                }
            });
        }

    });
</script>
