@php
    $siteStatus = App\Models\SiteStatus::current();
@endphp
<div class="card mb-3">
    <div class="card-body">
        <h5 class="card-title">Site Status
            <span class="badge {{ $siteStatus->is_active ? 'badge-success' : 'badge-secondary' }}">{{ $siteStatus->is_active ? 'Showing' : 'Off' }}</span>
        </h5>
        <p class="card-text">A message under the menu on every page, for everyone.</p>
        {!! Form::open(['url' => 'admin/settings/site-status', 'id' => 'siteStatusForm']) !!}
        <div class="form-group">
            {!! Form::label('siteStatusMessage', 'Message') !!}
            {!! Form::textarea('message', $siteStatus->message, ['class' => 'form-control', 'id' => 'siteStatusMessage', 'rows' => 2, 'maxlength' => 500]) !!}
        </div>
        <div class="row">
            <div class="col-md-4 form-group">
                {!! Form::label('siteStatusStyle', 'Style') !!}
                {!! Form::select('style', App\Models\SiteStatus::STYLES, $siteStatus->style, ['class' => 'form-control', 'id' => 'siteStatusStyle']) !!}
            </div>
            <div class="col-md-8 form-group">
                {!! Form::label('siteStatusLink', 'Link (Optional)') !!} {!! add_help('Where the message goes when it\'s clicked. Use a full address, or a page on this site such as /news.') !!}
                {!! Form::text('link', $siteStatus->link, ['class' => 'form-control', 'id' => 'siteStatusLink', 'maxlength' => 500, 'placeholder' => '/news']) !!}
            </div>
        </div>
        <div class="site-status mb-3" id="siteStatusPreview">
            <div class="alert border mb-0"></div>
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
        function preview() {
            var message = $('#siteStatusMessage').val().trim();
            var $text = $('#siteStatusLink').val().trim() ? $('<a href="#"></a>') : $('<span></span>');
            $('#siteStatusPreview .alert').attr('class', 'alert border mb-0 alert-' + $('#siteStatusStyle').val())
                .empty().append($text.text(message || 'Your message will look like this.'));
        }
        $('#siteStatusForm').on('input change', preview);
        $('#siteStatusPreview').on('click', 'a', function(e) {
            e.preventDefault();
        });
        preview();
    });
</script>
