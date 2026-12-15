<script>
    $(function() {
        $('#recipeTagList').selectize();

        function toggleChoice() {
            $('#recipeChoice').toggle(!$('#all_recipes').is(':checked'));
        }
        $('#all_recipes').on('change', toggleChoice);
        toggleChoice();
    });
</script>
