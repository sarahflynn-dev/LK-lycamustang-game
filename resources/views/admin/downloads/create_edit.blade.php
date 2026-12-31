@extends('admin.layout')

@section('admin-title')
    {{ $download->id ? 'Edit' : 'Add' }} Base
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'Downloads' => 'admin/downloads', ($download->id ? 'Edit' : 'Add') . ' Base' => $download->id ? 'admin/downloads/edit/' . $download->id : 'admin/downloads/create']) !!}

    <h1>{{ $download->id ? 'Edit' : 'Add' }} Base
        @if ($download->id)
            <a href="#" class="btn btn-danger float-right delete-download-button">Delete Base</a>
            <a href="{{ url('info/downloads') }}" class="btn btn-info float-right mr-2">View Page</a>
        @endif
    </h1>

    {!! Form::open(['url' => $download->id ? 'admin/downloads/edit/' . $download->id : 'admin/downloads/create', 'files' => true, 'id' => 'downloadForm']) !!}

    <h3>Basic Information</h3>

    <div class="row">
        <div class="col-md-6 form-group">
            {!! Form::label('name', 'Name') !!}
            {!! Form::text('name', $download->name, ['class' => 'form-control', 'maxlength' => 100, 'required']) !!}
        </div>
        <div class="col-md-6 form-group">
            {!! Form::label('section', 'Section (Optional)') !!} {!! add_help('The heading this is shown under, such as Mustangs or Handlers. Pick one you have used before, or type a new one.') !!}
            {!! Form::text('section', $download->section, ['class' => 'form-control', 'maxlength' => 100, 'list' => 'downloadSections', 'autocomplete' => 'off']) !!}
            <datalist id="downloadSections">
                @foreach ($sections as $section)
                    <option value="{{ $section }}"></option>
                @endforeach
            </datalist>
        </div>
    </div>

    <div class="form-group">
        {!! Form::label('description', 'Description (Optional)') !!}
        {!! Form::textarea('description', $download->description, ['class' => 'form-control', 'rows' => 3, 'maxlength' => 1000]) !!}
    </div>

    <div class="form-group">
        {!! Form::label('artist', 'Artist (Optional)') !!} {!! add_help('Who to credit for this base. Shown on its card.') !!}
        {!! Form::text('artist', $download->artist, ['class' => 'form-control', 'maxlength' => 100]) !!}
    </div>

    <h3>Preview</h3>
    <div class="form-group">
        @if ($download->previewUrl)
            <div class="download-preview-current mb-2"><img src="{{ $download->previewUrl }}" alt="Current preview" /></div>
        @endif
        {!! Form::label('preview', $download->previewUrl ? 'Replace Preview' : 'Preview Picture') !!}
        <div>{!! Form::file('preview', ['data-crop', 'id' => 'preview', 'accept' => '.png,.jpg,.jpeg,.gif,.webp']) !!}</div>
        <div class="text-muted small mt-1">PNG, JPG, GIF or WEBP. Everyone can see and save this picture, so consider a small or watermarked one.</div>
    </div>

    <h3>Files</h3>
    @if ($download->id && $download->files->count())
        <div class="mb-3">
            @foreach ($download->files as $file)
                <div class="download-file-row">
                    <div class="download-file-name">
                        <a href="{{ $file->url }}">{{ $file->name }}</a>
                        <div class="text-muted small">{{ $file->details }} &middot; {{ $file->download_count }} {{ Str::plural('download', $file->download_count) }}</div>
                    </div>
                    {!! Form::text('labels[' . $file->id . ']', $file->label, ['class' => 'form-control', 'maxlength' => 50, 'placeholder' => 'Label (optional)', 'aria-label' => 'Label for ' . $file->name]) !!}
                    <label class="download-file-remove">{!! Form::checkbox('remove_files[]', $file->id, false) !!} Remove</label>
                </div>
            @endforeach
        </div>
    @endif
    <div class="form-group">
        {!! Form::label('files', 'Add Files') !!} {!! add_help('You can pick several at once. A label is shown on the download button, such as Lines Only.') !!}
        <div>{!! Form::file('files[]', ['id' => 'files', 'multiple', 'accept' => '.' . implode(',.', $extensions)]) !!}</div>
        <div class="text-muted small mt-1">
            Up to {{ $maxFiles }} files and {{ App\Models\Download\DownloadFile::readableSize($maxSize) }} in total each time you save. For more, save and then add the rest.<br />
            File types: {{ implode(', ', $extensions) }}.
        </div>
        <div id="newFiles" class="mt-2"></div>
        <div id="uploadWarning" class="alert alert-danger mt-2 d-none" role="alert"></div>
    </div>

    <div class="form-group">
        {!! Form::checkbox('is_visible', 1, $download->is_visible, ['class' => 'form-check-input', 'data-toggle' => 'toggle', 'id' => 'is_visible']) !!}
        {!! Form::label('is_visible', 'Published', ['class' => 'form-check-label ml-3']) !!} {!! add_help('Turn this on to show the base to everyone. It needs a preview and at least one file first.') !!}
    </div>

    <div class="text-right">
        {!! Form::submit($download->id ? 'Save' : 'Add Base', ['class' => 'btn btn-primary', 'id' => 'downloadSubmit']) !!}
    </div>

    {!! Form::close() !!}
@endsection

@section('scripts')
    @parent
    <script>
        $(document).ready(function() {
            @if ($download->id)
                $('.delete-download-button').on('click', function(e) {
                    e.preventDefault();
                    loadModal("{{ url('admin/downloads/delete/' . $download->id) }}", 'Delete Base');
                });
            @endif

            var extensions = @json($extensions);
            var maxFiles = {{ $maxFiles }};
            var maxSize = {{ $maxSize }};
            var $submit = $('#downloadSubmit');

            function readableSize(bytes) {
                return bytes < 1048576 ? Math.max(1, Math.round(bytes / 1024)) + ' KB' : (bytes / 1048576).toFixed(1) + ' MB';
            }

            // Warns before a long upload that the server would refuse
            function check() {
                var files = Array.from($('#files')[0].files);
                var total = files.concat(Array.from($('#preview')[0].files)).reduce((sum, file) => sum + file.size, 0);
                var wrong = files.filter(file => !extensions.includes(file.name.split('.').pop().toLowerCase()));
                var warning = '';
                if (wrong.length) {
                    warning = 'These can\'t be uploaded: ' + wrong.map(file => file.name).join(', ') + '. Please use one of the file types above.';
                } else if (files.length > maxFiles) {
                    warning = 'You picked ' + files.length + ' files. Please add up to ' + maxFiles + ' at a time.';
                } else if (total > maxSize) {
                    warning = 'These come to ' + readableSize(total) + ', and the server accepts up to ' + readableSize(maxSize) + ' at a time. Please add fewer, or use a smaller file.';
                }
                $('#uploadWarning').text(warning).toggleClass('d-none', !warning);
                $submit.prop('disabled', Boolean(warning));
            }

            $('#files').on('change', function() {
                var $rows = $('#newFiles').empty();
                Array.from(this.files).forEach(function(file) {
                    $('<div class="download-file-row">').append(
                        $('<div class="download-file-name">').text(file.name).append($('<div class="text-muted small">').text(readableSize(file.size))),
                        $('<input type="text" name="new_labels[]" class="form-control" maxlength="50" placeholder="Label (optional)">').attr('aria-label', 'Label for ' + file.name)
                    ).appendTo($rows);
                });
                check();
            });
            $('#preview').on('change', check);

            $('#downloadForm').on('submit', function() {
                $submit.prop('disabled', true).val('Saving...');
            });
            // Coming back with the browser's Back button
            $(window).on('pageshow', function() {
                $submit.val('{{ $download->id ? 'Save' : 'Add Base' }}');
                check();
            });
        });
    </script>
@endsection
