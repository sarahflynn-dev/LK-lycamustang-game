<script>
    $(document).ready(function() {
        $('.edit-features').on('click', function(e) {
            e.preventDefault();
            loadModal("{{ url('admin/mustang/image') }}/" + $(this).data('id') + "/traits", 'Edit Traits');
        });
        $('.edit-notes').on('click', function(e) {
            e.preventDefault();
            $("div.imagenoteseditingparse").load("{{ url('admin/mustang/image') }}/" + $(this).data('id') + "/notes", function() {
                tinymce.init({
                    selector: '.imagenoteseditingparse .wysiwyg',
                    height: 500,
                    menubar: false,
                    convert_urls: false,
                    plugins: [
                        'advlist autolink lists link image charmap print preview anchor',
                        'searchreplace visualblocks code fullscreen spoiler',
                        'insertdatetime media table paste code help wordcount'
                    ],
                    toolbar: 'undo redo | formatselect | bold italic backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | link image | spoiler-add spoiler-remove | removeformat | code',
                    content_css: [
                        '{{ asset('css/app.css') }}',
                        '{{ asset('css/lorekeeper.css') }}',
                        '{{ asset('css/all.min.css') }}?v=7', // fontawesome
                    ],
                    spoiler_caption: 'Toggle Spoiler',
                    extended_valid_elements: '#i[class],#em[class]',
                    target_list: false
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
                tinymce.init({
                    selector: '.descriptioneditingparse .wysiwyg',
                    height: 500,
                    menubar: false,
                    convert_urls: false,
                    plugins: [
                        'advlist autolink lists link image charmap print preview anchor',
                        'searchreplace visualblocks code fullscreen spoiler',
                        'insertdatetime media table paste code help wordcount'
                    ],
                    toolbar: 'undo redo | formatselect | bold italic backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | link image | spoiler-add spoiler-remove | removeformat | code',
                    content_css: [
                        '{{ asset('css/app.css') }}',
                        '{{ asset('css/lorekeeper.css') }}',
                        '{{ asset('css/all.min.css') }}?v=7', // fontawesome
                    ],
                    spoiler_caption: 'Toggle Spoiler',
                    extended_valid_elements: '#i[class],#em[class]',
                    target_list: false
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
