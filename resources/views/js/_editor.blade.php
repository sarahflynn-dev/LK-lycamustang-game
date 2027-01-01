{{-- The settings every TinyMCE editor on the site shares. Start one with lwEditor({ selector: '.wysiwyg' }), plus anything that's different --}}
@php
    // What the finished text is shown in, so that the editor looks the same. See the views that show each kind of text
    $editorClass = match (true) {
        request()->is('admin/pages/*') => 'site-page-content parsed-text',
        request()->is('admin/data/traits/*', 'admin/data/currencies/*') => 'world-entry-text parsed-text',
        request()->is('admin/data/items/*', 'admin/data/item-categories/*', 'admin/data/trait-categories/*', 'admin/data/rarities/*', 'admin/data/species/*', 'admin/data/subtypes/*', 'admin/data/missions/*', 'admin/data/mission-categories/*') => 'world-entry-text editor-in-card',
        request()->is('admin/world/glossary/*') => 'parsed-text',
        request()->is('admin/world/*', 'admin/data/shops/*') => 'world-entry-text',
        default => 'parsed-text',
    };
    $editorStyles = array_map(fn($file) => asset('css/' . $file) . '?v=' . filemtime(public_path('css/' . $file)), array_filter(['app.css', 'lorekeeper.css', 'lycawilds.css', 'custom.css'], fn($file) => file_exists(public_path('css/' . $file))));
    // Font Awesome, with the same address as the page's own, so it's only downloaded once
    array_splice($editorStyles, 2, 0, asset('css/all.min.css') . '?v=7');
@endphp
@auth
    @include('widgets._icon_picker')
@endauth
<script>
    window.lwEditor = function(options) {
        return tinymce.init($.extend({
            height: 500,
            menubar: false,
            convert_urls: false,
            plugins: [
                'advlist autolink lists link image charmap print preview anchor',
                'searchreplace visualblocks code fullscreen spoiler',
                'insertdatetime media table paste code help wordcount'
            ],
            toolbar: 'undo redo | formatselect | bold italic backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | link image lwicon | spoiler-add spoiler-remove | removeformat | code',
            content_css: @json(array_values($editorStyles)),
            body_class: @json($editorClass),
            spoiler_caption: 'Toggle Spoiler',
            // Icons are empty <i> tags, which TinyMCE would otherwise turn into <em> and then remove
            extended_valid_elements: 'i[class|title|aria-hidden|style],em[class|style]',
            target_list: false,
            setup: function(editor) {
                lwEditorIcons(editor);
                lwEditorColors(editor);
            }
        }, options));
    };

    // Shows the square beside each color, as site.js does on the finished page. The code stays visible, so it can be changed.
    // The marker it uses is taken out again when the text is saved
    window.lwEditorColors = function(editor) {
        function paint() {
            var rules = {};
            editor.getBody().querySelectorAll('.hex').forEach(function(element) {
                var code = element.textContent.trim().replace(/^#?/, '#').toLowerCase();
                if (/^#([0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/.test(code)) {
                    element.setAttribute('data-mce-hex', code);
                    rules['.hex[data-mce-hex="' + code + '"] { --hex: ' + code + '; }'] = true;
                } else {
                    element.removeAttribute('data-mce-hex');
                }
            });
            var doc = editor.getDoc();
            var style = doc.getElementById('lwEditorColors') || $('<style id="lwEditorColors">').appendTo(doc.head)[0];
            style.textContent = Object.keys(rules).join('\n');
        }
        editor.on('PreInit', function() {
            editor.serializer.addAttributeFilter('data-mce-hex', function(nodes, name) {
                nodes.forEach(function(node) {
                    node.attr(name, null);
                });
            });
        });
        editor.on('init SetContent input Change Undo Redo', function() {
            if (editor.initialized) paint();
        });
    };

    // Adds the icon button, and the Hugeicons font. The font loads on its own, so the editor never waits for its server
    window.lwEditorIcons = function(editor) {
        editor.ui.registry.addButton('lwicon', {
            icon: 'emoji',
            tooltip: 'Insert icon',
            onAction: function() {
                if (window.lwIconPicker) lwIconPicker.open(editor);
            }
        });
        editor.on('init', function() {
            $('<link rel="stylesheet" href="https://use.hugeicons.com/font/icons.css">').appendTo(editor.getDoc().head);
        });
    };
</script>
