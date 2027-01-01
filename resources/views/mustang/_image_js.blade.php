<script>
    $(document).ready(function() {
        $('.edit-features').on('click', function(e) {
            e.preventDefault();
            loadModal("{{ url('admin/mustang/image') }}/" + $(this).data('id') + "/traits", 'Edit Traits');
        });
        $('.edit-notes').on('click', function(e) {
            e.preventDefault();
            $("div.imagenoteseditingparse").load("{{ url('admin/mustang/image') }}/" + $(this).data('id') + "/notes", function() {
                lwEditor({
                    selector: '.imagenoteseditingparse .wysiwyg'
                });
            });
            $(".edit-notes").remove();
        });
        $('.edit-credits').on('click', function(e) {
            e.preventDefault();
            loadModal("{{ url('admin/mustang/image') }}/" + $(this).data('id') + "/credits", 'Edit Image Credits');
        });
        $('.reupload-image').on('click', function(e) {
            e.preventDefault();
            loadModal("{{ url('admin/mustang/image') }}/" + $(this).data('id') + "/reupload", 'Reupload Image');
        });
        $('.active-image').on('click', function(e) {
            e.preventDefault();
            loadModal("{{ url('admin/mustang/image') }}/" + $(this).data('id') + "/active", 'Set Active');
        });
        $('.delete-image').on('click', function(e) {
            e.preventDefault();
            loadModal("{{ url('admin/mustang/image') }}/" + $(this).data('id') + "/delete", 'Delete Image');
        });
        $('.edit-stats').on('click', function(e) {
            e.preventDefault();
            loadModal("{{ url($mustang->is_geno ? 'admin/geno/' : 'admin/mustang/') }}/" + $(this).data('{{ $mustang->is_geno ? 'id' : 'slug' }}') + "/stats", 'Edit Mustang Stats');
        });
        $('.edit-lineage').on('click', function(e) {
            e.preventDefault();
            loadModal("{{ url('admin/lineage') }}/" + $(this).data('id'), 'Edit Lineage');
        });
        $('.edit-description').on('click', function(e) {
            e.preventDefault();
            $("div.descriptioneditingparse").load("{{ url($mustang->is_geno ? 'admin/geno/' : 'admin/mustang/') }}/" + $(this).data('{{ $mustang->is_geno ? 'id' : 'slug' }}') + "/description", function() {
                lwEditor({
                    selector: '.descriptioneditingparse .wysiwyg'
                });
            });
            $(".edit-description").remove();
        });
        $('.delete-mustang').on('click', function(e) {
            e.preventDefault();
            loadModal("{{ url($mustang->is_geno ? 'admin/geno/' : 'admin/mustang/') }}/" + $(this).data('{{ $mustang->is_geno ? 'id' : 'slug' }}') + "/delete", 'Delete Mustang');
        });

    });
</script>
