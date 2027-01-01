{{-- An icon picker for TinyMCE editors. Add a toolbar button that calls lwIconPicker.open(editor) --}}
<div class="modal fade icon-picker" id="iconPickerModal" tabindex="-1" role="dialog" aria-labelledby="iconPickerTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="iconPickerTitle">Insert Icon</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-row">
                    <div class="col-md-8 form-group">
                        <label for="iconPickerSearch" class="sr-only">Search icons</label>
                        <input type="search" class="form-control" id="iconPickerSearch" placeholder="Search icons, such as horse or star" autocomplete="off" />
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="iconPickerStyle" class="sr-only">Icon style</label>
                        <select class="form-control" id="iconPickerStyle">
                            <option value="fas">Solid</option>
                            <option value="far">Regular</option>
                            <option value="fab">Brands</option>
                        </select>
                    </div>
                </div>
                <div class="icon-picker-grid" id="iconPickerGrid" role="list"></div>
                <div class="small text-muted mt-2" id="iconPickerCount"></div>
                <hr />
                <label for="iconPickerClass">Or type an icon's classes</label> {!! add_help('For any Font Awesome or Hugeicons icon, such as fas fa-horse or hgi hgi-stroke hgi-barns.') !!}
                <div class="input-group">
                    <input type="text" class="form-control" id="iconPickerClass" placeholder="fas fa-horse" autocomplete="off" />
                    <div class="input-group-append">
                        <button type="button" class="btn btn-primary" id="iconPickerInsertClass">Insert</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    window.lwIconPicker = (function() {
        var icons = null;
        var editor = null;
        var limit = 240;

        function insert(classes) {
            classes = (classes || '').replace(/[^a-z0-9 _-]/gi, ' ').replace(/\s+/g, ' ').trim();
            if (!classes || !editor) return;
            $('#iconPickerModal').modal('hide');
            editor.focus();
            // The space keeps what's typed next out of the icon
            editor.insertContent('<i class="' + classes + '" aria-hidden="true"></i>&nbsp;');
        }

        function render() {
            var $grid = $('#iconPickerGrid').empty();
            if (!icons) {
                $grid.text('Loading icons...');
                return;
            }
            var style = $('#iconPickerStyle').val();
            var term = $('#iconPickerSearch').val().trim().toLowerCase().replace(/\s+/g, '-');
            var matches = icons[style].filter(function(name) {
                return !term || name.indexOf(term) !== -1;
            });
            matches.slice(0, limit).forEach(function(name) {
                $('<button type="button" class="icon-picker-item" role="listitem"></button>')
                    .attr('title', name.replace(/-/g, ' ')).attr('aria-label', name.replace(/-/g, ' '))
                    .data('icon', style + ' fa-' + name)
                    .append($('<i aria-hidden="true"></i>').addClass(style + ' fa-' + name))
                    .appendTo($grid);
            });
            $('#iconPickerCount').text(matches.length > limit ? 'Showing ' + limit + ' of ' + matches.length + ' icons. Search to narrow them down.' : matches.length ? matches.length + ' icon' + (matches.length == 1 ? '' : 's') :
                'No icons found.');
        }

        $(function() {
            $('#iconPickerModal').appendTo('body');
            $('#iconPickerSearch, #iconPickerStyle').on('input change', render);
            $('#iconPickerGrid').on('click', '.icon-picker-item', function() {
                insert($(this).data('icon'));
            });
            $('#iconPickerInsertClass').on('click', function() {
                insert($('#iconPickerClass').val());
            });
            $('#iconPickerClass').on('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    insert($(this).val());
                }
            });
            $('#iconPickerModal').on('shown.bs.modal', function() {
                $('#iconPickerSearch').trigger('focus');
            }).on('hidden.bs.modal', function() {
                // When the editor is in a popup too, keep that popup scrollable
                if ($('.modal.show').length) $('body').addClass('modal-open');
            });
        });

        return {
            open: function(ed) {
                editor = ed;
                $('#iconPickerModal').modal('show');
                if (!icons) {
                    render();
                    $.getJSON('{{ asset('js/fa-icons.json') }}?v=7', function(data) {
                        icons = data;
                        render();
                    });
                } else {
                    render();
                }
            }
        };
    })();
</script>
