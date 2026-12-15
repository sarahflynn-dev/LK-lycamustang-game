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
            count++;
        });

        function attachListeners(node) {
            node.find('.mustang-code').on('input', function(e) {
                var $parent = $(this).parent().parent().parent().parent();
                $parent.find('.mustang-image-loaded').load('{{ url('submissions/new/mustang') }}/'+$(this).val(), function(response, status, xhr) {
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
            });
        }


        $('.mustang-rewardable-type').on('change', function(e) {
                console.log('hello');
            var val = $(this).val();
            var $cell = $(this).parent().find('.mustang-loot-row-select');
                console.log($cell);

            var $clone = null;
            if(val == 'Item') $clone = $itemSelect.clone();
            else if (val == 'Currency') $clone = $currencySelect.clone();
            @if(isset($showLootTables) && $showLootTables)
                else if (val == 'LootTable') $clone = $tableSelect.clone();
            @endif

            $cell.html('');
            $cell.append($clone);
        });

        function attachRewardTypeListener(node) {
            node.on('change', function(e) {
                console.log($(this));
                console.log('hello');
                var val = $(this).val();
                var $cell = $(this).parent().parent().find('.mustang-loot-row-select');

                var $clone = null;
                if(val == 'Item') $clone = $itemSelect.clone();
                else if (val == 'Currency') $clone = $currencySelect.clone();
                @if(isset($showLootTables) && $showLootTables)
                    else if (val == 'LootTable') $clone = $tableSelect.clone();
                @endif

                $cell.html('');
                $cell.append($clone);
                $clone.selectize();
            });
        }

        function updateOptions() {
            if(flat) $('#flatOptions').removeClass('hide');
            else $('#flatOptions').addClass('hide');

            if(range) $('#rangeOptions').removeClass('hide');
            else $('#rangeOptions').addClass('hide');

            if(min) $('#minOptions').removeClass('hide');
            else $('#minOptions').addClass('hide');

            if(rate) $('#rateOptions').removeClass('hide');
            else $('#rateOptions').addClass('hide');
        }

        function updateRewardNames(node, id) {
            node.find('.mustang-rewardable-type').attr('name', 'mustang_rewardable_type[' + id + '][]');
            node.find('.mustang-rewardable-quantity').attr('name', 'mustang_rewardable_quantity[' + id + '][]');
            node.find('.mustang-currency-id').attr('name', 'mustang_currency_id[' + id + '][]');
            node.find('.mustang-item-id').attr('name', 'mustang_item_id[' + id + '][]');
            node.find('.mustang-table-id').attr('name', 'mustang_table_id[' + id + '][]');
        }

    });
</script>
