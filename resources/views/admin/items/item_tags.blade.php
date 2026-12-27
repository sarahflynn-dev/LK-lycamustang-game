@extends('admin.layout')

@section('admin-title')
    Item Tags
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'Items' => 'admin/data/items', 'Item Tags' => 'admin/data/item-tags']) !!}

    <h1>Item Tags</h1>

    <p>These are all the tags that can be added to items. Change as many as you like, then save them all together. This only changes how tags look: what each tag does stays the same, and tags are added to an item from that item's edit page.</p>

    <p class="small text-muted">
        For an icon, enter its Font Awesome or Hugeicons class, or paste its whole <code>&lt;i&gt;</code> tag. Leave it empty for no icon. <strong>On items</strong> also shows the icon before the name of every item with that tag.
    </p>

    {!! Form::open(['url' => 'admin/data/item-tags', 'id' => 'itemTagForm']) !!}
    <div class="table-responsive">
        <table class="table table-sm item-tag-table">
            <thead>
                <tr>
                    <th>Preview</th>
                    <th>Name</th>
                    <th>Icon</th>
                    <th class="text-center">Text</th>
                    <th class="text-center">Background</th>
                    <th class="text-center">On items</th>
                    <th class="text-right">Used by</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($types as $tag => $type)
                    <tr class="item-tag-row">
                        <td>
                            <span class="badge item-tag-preview" style="color: {{ $type['text_color'] }}; background-color: {{ $type['background_color'] }};">{!! \App\Models\Item\ItemTagType::iconHtml($tag) !!}<span>{{ $type['name'] }}</span></span>
                        </td>
                        <td>
                            {!! Form::text('tags[' . $tag . '][name]', $type['name'], ['class' => 'form-control form-control-sm item-tag-name', 'maxlength' => 50, 'required', 'aria-label' => 'Name of ' . $type['name']]) !!}
                            <div class="small text-muted">{{ $tag }}</div>
                        </td>
                        <td>
                            {!! Form::text('tags[' . $tag . '][icon]', $type['icon'], ['class' => 'form-control form-control-sm item-tag-icon', 'maxlength' => 255, 'list' => 'itemTagIcons', 'placeholder' => 'None', 'autocomplete' => 'off', 'aria-label' => 'Icon for ' . $type['name']]) !!}
                        </td>
                        <td class="text-center">
                            {!! Form::color('tags[' . $tag . '][text_color]', $type['text_color'], ['class' => 'item-tag-color item-tag-text', 'aria-label' => 'Text color of ' . $type['name']]) !!}
                        </td>
                        <td class="text-center">
                            {!! Form::color('tags[' . $tag . '][background_color]', $type['background_color'], ['class' => 'item-tag-color item-tag-background', 'aria-label' => 'Background color of ' . $type['name']]) !!}
                        </td>
                        <td class="text-center">
                            {!! Form::hidden('tags[' . $tag . '][show_on_items]', 0, ['id' => null]) !!}
                            {!! Form::checkbox('tags[' . $tag . '][show_on_items]', 1, $type['show_on_items'], ['aria-label' => 'Show the icon before items tagged ' . $type['name']]) !!}
                        </td>
                        <td class="text-right">{{ $counts[$tag] ?? 0 }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <datalist id="itemTagIcons">
        <option value="item-icon-tack">Saddle (solid)</option>
        <option value="fas fa-image">Image</option>
        <option value="fas fa-tshirt">Shirt</option>
        <option value="fas fa-scroll">Scroll</option>
        <option value="fas fa-box-open">Box</option>
        <option value="fas fa-dna">DNA</option>
        <option value="fas fa-star">Star</option>
        <option value="fas fa-magic">Magic wand</option>
    </datalist>

    <div class="text-right mb-3">
        {!! Form::submit('Save All', ['class' => 'btn btn-primary']) !!}
    </div>
    {!! Form::close() !!}
@endsection

@section('scripts')
    @parent
    <script>
        $(document).ready(function() {
            // Pasted icons: keep only the classes, in the names this site's Font Awesome knows. ItemService does the same on saving.
            function iconClasses(value) {
                var pasted = value.match(/class\s*=\s*["']([^"']*)["']/i);
                return (pasted ? pasted[1] : value).replace(/\bfa-solid\b/g, 'fas').replace(/\bfa-regular\b/g, 'far').replace(/\bfa-brands\b/g, 'fab').trim();
            }

            $('#itemTagForm').on('input change', 'input', function() {
                var $row = $(this).closest('.item-tag-row');
                var $preview = $row.find('.item-tag-preview');
                var icon = iconClasses($row.find('.item-tag-icon').val());
                $preview.css({
                    color: $row.find('.item-tag-text').val(),
                    backgroundColor: $row.find('.item-tag-background').val()
                });
                $preview.empty();
                if (icon) $preview.append($('<i>').addClass(icon + ' item-icon'));
                $preview.append($('<span>').text($row.find('.item-tag-name').val()));
            }).on('change', '.item-tag-icon', function() {
                $(this).val(iconClasses($(this).val()));
            });
        });
    </script>
@endsection
