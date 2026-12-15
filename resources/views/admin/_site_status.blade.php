@php
    $siteStatus = App\Models\SiteStatus::current();
@endphp
<div class="card mb-3">
    <div class="card-body">
        <h5 class="card-title">Site Status
            <span class="badge {{ $siteStatus->is_active ? 'badge-success' : 'badge-secondary' }}">{{ $siteStatus->is_active ? 'Showing' : 'Off' }}</span>
        </h5>
        {!! Form::open(['url' => 'admin/settings/site-status', 'id' => 'siteStatusForm']) !!}
        <div class="form-group">
            {!! Form::label('siteStatusMessage', 'Message') !!} {!! add_help('Up to 500 characters, not counting formatting. Press Shift+Enter for a line break.') !!}
            {!! Form::textarea('status_message', old('status_message', $siteStatus->message), ['class' => 'form-control', 'id' => 'siteStatusMessage', 'rows' => 3]) !!}
        </div>
        <div class="row">
            <div class="col-md-4 form-group">
                {!! Form::label('siteStatusStyle', 'Style') !!}
                {!! Form::select('style', App\Models\SiteStatus::STYLES, $siteStatus->style, ['class' => 'form-control', 'id' => 'siteStatusStyle']) !!}
            </div>
            <div class="col-md-8 form-group">
                {!! Form::label('siteStatusLink', 'Link (Optional)') !!} {!! add_help('Where the message goes when it\'s clicked. Use a full address, or a page on this site such as /news. Not used if the message has its own links.') !!}
                {!! Form::text('link', $siteStatus->link, ['class' => 'form-control', 'id' => 'siteStatusLink', 'maxlength' => 500, 'placeholder' => '/news']) !!}
            </div>
        </div>
        <div class="site-status mb-3" id="siteStatusPreview">
            <div class="alert mb-0"></div>
        </div>
        <div class="d-flex flex-wrap align-items-center justify-content-between">
            <div>
                {!! Form::checkbox('is_active', 1, $siteStatus->is_active, ['class' => 'form-check-input', 'data-toggle' => 'toggle', 'id' => 'siteStatusActive']) !!}
                {!! Form::label('siteStatusActive', 'Show on Site', ['class' => 'form-check-label ml-3']) !!}
            </div>
            {!! Form::submit('Save', ['class' => 'btn btn-primary']) !!}
        </div>
        {!! Form::close() !!}
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // The preview shows the formatting, but never runs anything from the message
        function cleanHtml(html) {
            var doc = new DOMParser().parseFromString('<div>' + html + '</div>', 'text/html');
            doc.querySelectorAll('script, style, iframe, object, embed, form').forEach(function(el) {
                el.remove();
            });
            doc.querySelectorAll('*').forEach(function(el) {
                [...el.attributes].forEach(function(attr) {
                    if (/^on/i.test(attr.name) || /^\s*javascript:/i.test(attr.value)) {
                        el.removeAttribute(attr.name);
                    }
                });
            });
            return doc.body.firstChild.innerHTML;
        }

        function preview() {
            var editor = window.tinymce && tinymce.get('siteStatusMessage');
            var html = (editor ? editor.getContent() : $('#siteStatusMessage').val()).trim();
            var hasText = $('<div>').html(html).text().trim() !== '';
            var wrap = $('#siteStatusLink').val().trim() && html.indexOf('<a ') === -1;
            var $text = $(wrap ? '<a href="#" class="site-status-message"></a>' : '<div class="site-status-message"></div>');
            if (hasText) {
                $text.html(cleanHtml(html));
            } else {
                $text.text('Your message will look like this.');
            }
            $('#siteStatusPreview .alert').attr('class', 'alert mb-0 alert-' + $('#siteStatusStyle').val()).empty().append($text);
        }

        tinymce.init({
            selector: '#siteStatusMessage',
            height: 160,
            menubar: false,
            statusbar: false,
            convert_urls: false,
            forced_root_block: false,
            plugins: ['autolink link lists paste code'],
            toolbar: 'bold italic underline strikethrough | forecolor | link lwicon | bullist numlist | removeformat | code',
            // Icons are empty <i> tags, which TinyMCE would otherwise turn into <em> and then remove
            extended_valid_elements: 'i[class|title|aria-hidden|style]',
            content_css: [
                '{{ asset('css/app.css') }}',
                '{{ asset('css/lorekeeper.css') }}',
                '{{ asset('css/all.min.css') }}',
                '{{ asset('css/lycawilds.css') }}',
            ],
            target_list: false,
            setup: function(editor) {
                editor.ui.registry.addButton('lwicon', {
                    icon: 'emoji',
                    tooltip: 'Insert icon',
                    onAction: function() {
                        lwIconPicker.open(editor);
                    }
                });
                editor.on('input change keyup SetContent ExecCommand', preview);
            }
        });
        $('#siteStatusForm').on('input change', preview);
        $('#siteStatusPreview').on('click', 'a', function(e) {
            e.preventDefault();
        });
        preview();
    });
</script>

@include('widgets._icon_picker')
