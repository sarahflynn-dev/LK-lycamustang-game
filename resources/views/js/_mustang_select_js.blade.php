<script>
    $(document).ready(function() {
        var $addMustang = $('#addMustang');
        var $components = $('#mustangComponents');
        var $rewards = $('#rewards');
        var $mustangs = $('#mustangs');
        var count = 0;

        $('#mustangs .submission-mustang').each(function(index) {
            attachListeners($(this));
        });

        $addMustang.on('click', function(e) {
            e.preventDefault();
            $clone = $components.find('.submission-mustang').clone();
            attachListeners($clone);
            attachRewardTypeListener($clone.find('.mustang-rewardable-type'));
            $mustangs.append($clone);
            $clone.find('.mustang-code').selectize();
            count++;
        });

        function attachListeners(node) {
            node.find('.mustang-code').on('change', function(e) {
                var $parent = $(this).parent().parent().parent().parent();
                $parent.find('.mustang-image-loaded').load('{{ url('submissions/new/mustang') }}/' + $(this).val(), function(response, status, xhr) {
                    $parent.find('.mustang-image-blank').addClass('hide');
                    $parent.find('.mustang-image-loaded').removeClass('hide');
                    $parent.find('.mustang-rewards').removeClass('hide');
                    updateRewardNames(node, node.find('.mustang-info').data('id'));
                });
            });
            node.find('.remove-mustang').on('click', function(e) {
                e.preventDefault();
                $(this).parent().parent().parent().remove();
            });
            node.find('.add-reward').on('click', function(e) {
                e.preventDefault();
                $clone = $components.find('.mustang-reward-row').clone();
                $clone.find('.remove-reward').on('click', function(e) {
                    e.preventDefault();
                    $(this).parent().parent().remove();
                });
                updateRewardNames($clone, node.find('.mustang-info').data('id'));
                $(this).parent().parent().find('.mustang-rewards').append($clone);
                attachRewardTypeListener(node.find('.mustang-rewardable-type'));
            });
            attachRewardTypeListener(node.find('.mustang-rewardable-type'));
        }

        function attachRewardTypeListener(node) {
            node.on('change', function(e) {
                var val = $(this).val();
                var $cell = $(this).parent().parent().find('.lootDivs');

                $cell.children().addClass('hide');
                $cell.children().children().val(null);

                if (val == 'Item') {
                    $cell.children('.mustang-items').addClass('show');
                    $cell.children('.mustang-items').removeClass('hide');
                    $cell.children('.mustang-items');
                } else if (val == 'Currency') {
                    $cell.children('.mustang-currencies').addClass('show');
                    $cell.children('.mustang-currencies').removeClass('hide');
                } else if (val == 'LootTable') {
                    $cell.children('.mustang-tables').addClass('show');
                    $cell.children('.mustang-tables').addClass('show');
                    $cell.children('.mustang-tables').removeClass('hide');
                }
            });
        }

        function updateRewardNames(node, id) {
            node.find('.mustang-rewardable-type').attr('name', 'mustang_rewardable_type[' + id + '][]');
            node.find('.mustang-rewardable-quantity').attr('name', 'mustang_rewardable_quantity[' + id + '][]');
            node.find('.mustang-currency-id').attr('name', 'mustang_rewardable_id[' + id + '][]');
            node.find('.mustang-item-id').attr('name', 'mustang_rewardable_id[' + id + '][]');
            node.find('.mustang-table-id').attr('name', 'mustang_rewardable_id[' + id + '][]');
        }

    });
</script>
