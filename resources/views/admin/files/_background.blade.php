<div class="card mb-3" id="backgroundCard">
    <div class="card-body">
        {!! Form::open(['url' => 'admin/images/background', 'files' => true]) !!}
        <div class="row">
            <div class="col-12 col-md-3 mb-3 mb-md-0">
                <div class="background-preview" id="backgroundPreview" role="img" aria-label="Preview of the site background" data-image="{{ $background->imageUrl }}"></div>
                <small class="text-muted">Preview. Nothing changes on the site until you save.</small>
            </div>
            <div class="col-12 col-md-9">
                <h3 class="card-heading">Background Image
                    @if ($background->image)
                        <a href="{{ $background->imageUrl }}" class="btn btn-info btn-sm float-right">View Current</a>
                    @endif
                </h3>
                <p>The background behind every page. Use an image, a color, or both: the color shows wherever the image is transparent or doesn't reach. PNG, JPG, GIF or WebP format.</p>

                <div class="form-group">
                    <div class="custom-file">
                        {!! Form::label('backgroundImage', 'Choose file...', ['class' => 'custom-file-label']) !!}
                        {!! Form::file('image', ['class' => 'custom-file-input', 'id' => 'backgroundImage', 'accept' => 'image/png,image/jpeg,image/gif,image/webp']) !!}
                    </div>
                    @if ($background->image)
                        <div class="form-check mt-2">
                            {!! Form::checkbox('remove_image', 1, false, ['class' => 'form-check-input', 'id' => 'removeBackground']) !!}
                            {!! Form::label('removeBackground', 'Remove current image', ['class' => 'form-check-label']) !!}
                        </div>
                    @endif
                </div>

                <div class="form-group">
                    {!! Form::label('behavior', 'Image Behavior') !!}
                    {!! Form::select('behavior', array_map(fn($behavior) => $behavior[0], App\Models\SiteBackground::BEHAVIORS), old('behavior', $background->behavior), ['class' => 'form-control', 'id' => 'behavior']) !!}
                </div>

                <div class="form-group form-check">
                    {!! Form::checkbox('is_fixed', 1, $background->is_fixed, ['class' => 'form-check-input', 'id' => 'isFixed']) !!}
                    {!! Form::label('isFixed', 'Keep the background still while the page scrolls', ['class' => 'form-check-label']) !!}
                </div>

                <div class="form-group">
                    {!! Form::label('fill', 'Background Color') !!}
                    {!! Form::select('fill', App\Models\SiteBackground::FILLS, old('fill', $background->fill), ['class' => 'form-control', 'id' => 'fill']) !!}
                </div>

                <div class="row">
                    @foreach (['color_1' => 'Color', 'color_2' => 'Second Color'] as $field => $label)
                        <div class="col-sm-6 form-group" id="{{ $field }}Group">
                            {!! Form::label($field, $label) !!}
                            <div class="d-flex">
                                <input type="color" class="background-swatch mr-2" value="{{ old($field, $background->$field) }}" data-for="{{ $field }}" aria-label="{{ $label }} picker">
                                {!! Form::text($field, old($field, $background->$field), ['class' => 'form-control', 'id' => $field, 'maxlength' => 7, 'pattern' => '#[0-9A-Fa-f]{6}', 'title' => 'A HEX color, such as #b2501f', 'required']) !!}
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="form-group" id="angleGroup">
                    <label for="angle">Gradient Angle: <span id="angleValue"></span>&deg;</label>
                    <input type="range" class="custom-range" name="angle" id="angle" min="0" max="360" step="5" value="{{ old('angle', $background->angle) }}">
                </div>

                <div class="text-right">
                    {!! Form::submit('Save Background', ['class' => 'btn btn-primary']) !!}
                </div>
            </div>
        </div>
        {!! Form::close() !!}
    </div>
</div>

@section('scripts')
    @parent
    <script>
        $(document).ready(function() {
            // [size, repeat, position] for each behavior, shared with the live site
            const behaviors = @json(array_map(fn($behavior) => array_slice($behavior, 1), App\Models\SiteBackground::BEHAVIORS));
            const $card = $('#backgroundCard');
            const $preview = $('#backgroundPreview');
            let uploadUrl = null;

            function updatePreview() {
                const fill = $('#fill').val();
                const gradient = fill === 'linear' || fill === 'radial';
                $('#color_1Group').toggle(fill !== 'none');
                $('#color_2Group').toggle(gradient);
                $('#angleGroup').toggle(fill === 'linear');
                $('#angleValue').text($('#angle').val());

                const color1 = $('#color_1').val();
                const color2 = $('#color_2').val();
                const image = uploadUrl || ($('#removeBackground').is(':checked') ? null : $preview.data('image'));
                const layers = [];
                if (image) {
                    const [size, repeat, position] = behaviors[$('#behavior').val()];
                    layers.push(`url("${image}") ${position} / ${size} ${repeat}`);
                }
                if (fill === 'linear') layers.push(`linear-gradient(${$('#angle').val()}deg, ${color1}, ${color2})`);
                if (fill === 'radial') layers.push(`radial-gradient(circle at center, ${color1}, ${color2})`);
                $preview.css('background', layers.join(', ') || 'none').css('background-color', fill === 'solid' ? color1 : '#ffffff');
            }

            $('#backgroundImage').on('change', function() {
                if (uploadUrl) URL.revokeObjectURL(uploadUrl);
                uploadUrl = this.files.length ? URL.createObjectURL(this.files[0]) : null;
                updatePreview();
            });
            // The swatch and the HEX box always show the same color
            $card.on('input', '.background-swatch', function() {
                $('#' + $(this).data('for')).val(this.value);
            });
            $card.on('input', '#color_1, #color_2', function() {
                if (/^#[0-9a-f]{6}$/i.test(this.value)) $card.find(`.background-swatch[data-for="${this.id}"]`).val(this.value);
            });
            $card.on('input change', 'input:not([type=file]), select', updatePreview);
            updatePreview();
        });
    </script>
@endsection
