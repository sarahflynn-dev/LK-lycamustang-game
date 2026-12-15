@extends('mustang.layout')

@section('profile-title')
    {{ $mustang->fullName }} - Upload New Image
@endsection

@section('profile-content')
    {!! breadcrumbs(['Discovered Mustangs' => 'masterlist', $mustang->fullName => $mustang->url]) !!}

    @include('mustang._header', ['mustang' => $mustang])

    <p>This will add a new image to the mustang's gallery. The mustang's active image will be changed to the new one automatically. If the mustang is marked as visible, the owner of the mustang will be notified of the upload.</p>

    {!! Form::open(['url' => 'admin/mustang/' . $mustang->slug . '/image', 'files' => true]) !!}

    <h3>Validity</h3>

    <div class="form-group">
        {!! Form::checkbox('is_valid', 1, 1, ['class' => 'form-check-input', 'data-toggle' => 'toggle']) !!}
        {!! Form::label('is_valid', 'Is Valid', ['class' => 'form-check-label ml-3']) !!} {!! add_help('If this is turned off, the image will still be visible, but displayed with a note that the image is not a valid reference.') !!}
    </div>

    <h3>Image Upload</h3>

    <div class="form-group">
        {!! Form::label('Mustang Image') !!} {!! add_help('This is the full masterlist image. Note that the image is not protected in any way, so take precautions to avoid art/design theft.') !!}
        <div class="custom-file">
            {!! Form::label('image', 'Choose file...', ['class' => 'custom-file-label']) !!}
            {!! Form::file('image', ['class' => 'custom-file-input', 'id' => 'mainImage']) !!}
        </div>
        <div class="small text-muted mt-1">Must be exactly {{ App\Models\Mustang\MustangImage::ART_WIDTH }} x {{ App\Models\Mustang\MustangImage::ART_HEIGHT }} pixels, up to 20MB.
        </div>
    </div>
    <p class="alert alert-info">
        This section is for crediting the image creators. The first box is for the designer or artist's on-site username (if any). The second is for a link to the designer or artist if they don't have an account on the site.
    </p>
    <div class="form-group">
        {!! Form::label('Designer(s)') !!}
        <div id="designerList">
            <div class="mb-2 d-flex">
                {!! Form::select('designer_id[]', $users, null, ['class' => 'form-control mr-2 selectize', 'placeholder' => 'Select a Designer']) !!}
                {!! Form::text('designer_url[]', null, ['class' => 'form-control mr-2', 'placeholder' => 'Designer URL']) !!}
                <a href="#" class="add-designer btn btn-link" data-toggle="tooltip" title="Add another designer">+</a>
            </div>
        </div>
        <div class="designer-row hide mb-2">
            {!! Form::select('designer_id[]', $users, null, ['class' => 'form-control mr-2 designer-select', 'placeholder' => 'Select a Designer']) !!}
            {!! Form::text('designer_url[]', null, ['class' => 'form-control mr-2', 'placeholder' => 'Designer URL']) !!}
            <a href="#" class="add-designer btn btn-link" data-toggle="tooltip" title="Add another designer">+</a>
        </div>
    </div>
    <div class="form-group">
        {!! Form::label('Artist(s)') !!}
        <div id="artistList">
            <div class="mb-2 d-flex">
                {!! Form::select('artist_id[]', $users, null, ['class' => 'form-control mr-2 selectize', 'placeholder' => 'Select an Artist']) !!}
                {!! Form::text('artist_url[]', null, ['class' => 'form-control mr-2', 'placeholder' => 'Artist URL']) !!}
                <a href="#" class="add-artist btn btn-link" data-toggle="tooltip" title="Add another artist">+</a>
            </div>
        </div>
        <div class="artist-row hide mb-2">
            {!! Form::select('artist_id[]', $users, null, ['class' => 'form-control mr-2 artist-select', 'placeholder' => 'Select an Artist']) !!}
            {!! Form::text('artist_url[]', null, ['class' => 'form-control mr-2', 'placeholder' => 'Artist URL']) !!}
            <a href="#" class="add-artist btn btn-link mb-2" data-toggle="tooltip" title="Add another artist">+</a>
        </div>
    </div>

    <div class="form-group">
        {!! Form::label('Image Notes (Optional)') !!} {!! add_help('This section is for making additional notes about the image.') !!}
        {!! Form::textarea('image_description', old('image_description'), ['class' => 'form-control wysiwyg']) !!}
    </div>

    <h3>
        {{-- <div class="float-right"><a href="#" class="btn btn-info btn-sm" data-toggle="tooltip" title="This will fill the below fields with the same data as the mustang's current image. Note that this will overwrite any changes made below.">Fill Data</a></div> --}}
        Traits
    </h3>

    <div class="form-group">
        {!! Form::label('Species') !!}
        {!! Form::select('species_id', $specieses, old('species_id') ?: $mustang->image->species_id, ['class' => 'form-control', 'id' => 'species']) !!}
    </div>

    <div class="form-group" id="subtypes">
        {!! Form::label('Subtype (Optional)') !!}
        {!! Form::select('subtype_id', $subtypes, old('subtype_id') ?: $mustang->image->subtype_id, ['class' => 'form-control', 'id' => 'subtype']) !!}
    </div>

    <div class="form-group">
        {!! Form::label('Mustang Rarity') !!}
        {!! Form::select('rarity_id', $rarities, old('rarity_id') ?: $mustang->image->rarity_id, ['class' => 'form-control']) !!}
    </div>

    <div class="form-group">
        {!! Form::label('Traits') !!}
        <div><a href="#" class="btn btn-primary mb-2" id="add-feature">Add Trait</a></div>
        <div id="featureList">
            @if (config('lorekeeper.extensions.autopopulate_image_features'))
                @foreach ($mustang->image->features as $feature)
                    <div class="d-flex mb-2">
                        {!! Form::select('feature_id[]', $features, $feature->feature_id, ['class' => 'form-control mr-2 feature-select original', 'placeholder' => 'Select Trait']) !!}
                        {!! Form::text('feature_data[]', $feature->data, ['class' => 'form-control mr-2', 'placeholder' => 'Extra Info (Optional)']) !!}
                        <a href="#" class="remove-feature btn btn-danger mb-2">×</a>
                    </div>
                @endforeach
            @endif
        </div>
        <div class="feature-row hide mb-2">
            {!! Form::select('feature_id[]', $features, null, ['class' => 'form-control mr-2 feature-select', 'placeholder' => 'Select Trait']) !!}
            {!! Form::text('feature_data[]', null, ['class' => 'form-control mr-2', 'placeholder' => 'Extra Info (Optional)']) !!}
            <a href="#" class="remove-feature btn btn-danger mb-2">×</a>
        </div>
    </div>

    <div class="text-right">
        {!! Form::submit('Create Image', ['class' => 'btn btn-primary']) !!}
    </div>
    {!! Form::close() !!}

@endsection

@section('scripts')
    @parent
    <script>
        $(document).ready(function() {


            // Designers and artists //////////////////////////////////////////////////////////////////////

            $('.selectize').selectize();
            $('.add-designer').on('click', function(e) {
                e.preventDefault();
                addDesignerRow($(this));
            });

            function addDesignerRow($trigger) {
                var $clone = $('.designer-row').clone();
                $('#designerList').append($clone);
                $clone.removeClass('hide designer-row');
                $clone.addClass('d-flex');
                $clone.find('.add-designer').on('click', function(e) {
                    e.preventDefault();
                    addDesignerRow($(this));
                })
                $clone.find('.designer-select').selectize();
                $trigger.css({
                    visibility: 'hidden'
                });
            }

            $('.add-artist').on('click', function(e) {
                e.preventDefault();
                addArtistRow($(this));
            });

            function addArtistRow($trigger) {
                var $clone = $('.artist-row').clone();
                $('#artistList').append($clone);
                $clone.removeClass('hide artist-row');
                $clone.addClass('d-flex');
                $clone.find('.add-artist').on('click', function(e) {
                    e.preventDefault();
                    addArtistRow($(this));
                })
                $clone.find('.artist-select').selectize();
                $trigger.css({
                    visibility: 'hidden'
                });
            }

            // Traits /////////////////////////////////////////////////////////////////////////////////////

            $('#add-feature').on('click', function(e) {
                e.preventDefault();
                addFeatureRow();
            });
            $('.remove-feature').on('click', function(e) {
                e.preventDefault();
                removeFeatureRow($(this));
            })

            function addFeatureRow() {
                var $clone = $('.feature-row').clone();
                $('#featureList').append($clone);
                $clone.removeClass('hide feature-row');
                $clone.addClass('d-flex');
                $clone.find('.remove-feature').on('click', function(e) {
                    e.preventDefault();
                    removeFeatureRow($(this));
                })
                @if (config('lorekeeper.extensions.organised_traits_dropdown'))
                    $clone.find('.feature-select').selectize({
                        render: {
                            item: featureSelectedRender
                        }
                    });
                @else
                    $clone.find('.feature-select').selectize();
                @endif
            }

            function removeFeatureRow($trigger) {
                $trigger.parent().remove();
            }

            function featureSelectedRender(item, escape) {
                return '<div><span>' + escape(item["text"].trim()) + ' (' + escape(item["optgroup"].trim()) + ')' + '</span></div>';
            }



        });



        $("#species").change(function() {
            var species = $('#species').val();
            var id = '<?php echo $mustang->image->id; ?>';
            $.ajax({
                type: "GET",
                url: "{{ url('admin/mustang/image/subtype') }}?species=" + species + "&id=" + id,
                dataType: "text"
            }).done(function(res) {
                $("#subtypes").html(res);
            }).fail(function(jqXHR, textStatus, errorThrown) {
                alert("AJAX call failed: " + textStatus + ", " + errorThrown);
            });

        });
    </script>
@endsection
