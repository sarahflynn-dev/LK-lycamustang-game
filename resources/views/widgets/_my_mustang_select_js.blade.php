<script>
    $(document).ready(function() {
        var $userMustangCategory = $('#userMustangCategory');
        $userMustangCategory.on('change', function(e) {
            refreshMustangCategory();
        });
        $('.mustang-stack').on('click', function(e) {
            if (!$(this).parent().parent().hasClass('disabled')) {
                var $parent = $(this).parent().parent().parent();
                $parent.toggleClass('category-selected');
                $parent.find('.mustang-checkbox').prop('checked', $parent.hasClass('category-selected'));
                refreshMustangCategory();
            }
        });
        $('.mustangs-select-all').on('click', function(e) {
            e.preventDefault();
            var $target = $('.user-mustang:not(.hide):not(.select-disabled)');
            $target.addClass('category-selected');
            $target.find('.mustang-checkbox').prop('checked', true);
        });
        $('.mustangs-clear-selection').on('click', function(e) {
            e.preventDefault();
            var $target = $('.user-mustang:not(.hide)');
            $target.removeClass('category-selected');
            $target.find('.mustang-checkbox').prop('checked', false);
        });

        function refreshMustangCategory() {
            var display = $userMustangCategory.val();
            $('.user-mustang').addClass('hide');
            $('.user-mustangs .category-' + display).removeClass('hide');
        }
    });
</script>
