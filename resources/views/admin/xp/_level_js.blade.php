<script>
    $(document).ready(function() {
        // Numbers for new rows only have to differ from the ones on the page
        var next = 1000;

        $('.xp-sortable').sortable({
            items: '.xp-row',
            handle: '.xp-handle',
            axis: 'y'
        });

        $('.xp-add').on('click', function(e) {
            e.preventDefault();
            var $rows = $(this).siblings('.xp-rows');
            var html = $($rows.hasClass('xp-sortable') ? '#xpOptionRow' : '#xpLevelRow').html();
            var $row = $($.trim(html.replace(/NAME/g, $rows.data('name')).replace(/INDEX/g, next++)));
            $rows.append($row);
            $row.find('input[type="text"]').trigger('focus');
        });

        // Rewards: the second list depends on the type
        function fillChoices($reward) {
            var $id = $reward.find('.xp-reward-id');
            $id.html($('#xpChoices' + $reward.find('.xp-reward-type').val()).html()).val($id.data('selected') || '');
            if ($id.val() === null) $id.val('');
            $id.data('selected', '');
        }
        $('.xp-reward').each(function() {
            fillChoices($(this));
        });
        $('.xp-levels').on('click', '.xp-add-reward', function(e) {
            e.preventDefault();
            var $rewards = $(this).siblings('.xp-rewards');
            var $reward = $($.trim($('#xpRewardRow').html().replace(/NAME/g, $rewards.data('name')).replace(/INDEX/g, next++)));
            $rewards.append($reward);
            fillChoices($reward);
        }).on('change', '.xp-reward-type', function() {
            fillChoices($(this).closest('.xp-reward'));
        }).on('click', '.xp-remove-reward', function(e) {
            e.preventDefault();
            $(this).closest('.xp-reward').remove();
        });

        $('.xp-rows').on('click', '.xp-remove', function(e) {
            e.preventDefault();
            var $row = $(this).closest('.xp-row');
            var $level = $row.closest('.xp-level');
            ($level.length ? $level : $row).remove();
        });
    });
</script>
