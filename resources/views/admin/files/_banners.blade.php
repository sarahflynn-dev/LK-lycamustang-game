{{-- The banners behind the dashboard headers. Each is saved on its own. --}}
<div class="card mb-3" id="bannersCard">
    <div class="card-body">
        <h3 class="card-heading">Banners</h3>
        <p>Landscape images behind the big headers on the Home page and the Admin Dashboard. Default is used wherever a header has no banner of its own; with none at all, the header shows a plain gradient. Wide images work best, about 2400&times;500 pixels. PNG, JPG, GIF or WebP format.</p>
        @foreach ($banners as $key => $banner)
            {!! Form::open(['url' => 'admin/images/banner/' . $key, 'files' => true, 'class' => 'banner-form' . ($loop->last ? '' : ' mb-4 pb-4 border-bottom')]) !!}
            <div class="row">
                <div class="col-12 col-md-4 mb-3 mb-md-0">
                    <div class="banner-preview" style="{{ $banner->css }}" role="img" aria-label="Preview of the {{ App\Models\SiteBanner::KEYS[$key][0] }} banner" data-image="{{ $banner->imageUrl }}">
                        @if (!$banner->image)
                            <span>{{ $key == 'default' ? 'No banner: the gradient shows' : 'No banner: the Default shows' }}</span>
                        @endif
                    </div>
                </div>
                <div class="col-12 col-md-8">
                    <h5 class="mb-1">{{ App\Models\SiteBanner::KEYS[$key][0] }}
                        @if ($banner->image)
                            <a href="{{ $banner->imageUrl }}" class="btn btn-info btn-sm float-right">View Current</a>
                        @endif
                    </h5>
                    <p class="small text-muted">{{ App\Models\SiteBanner::KEYS[$key][1] }}</p>
                    <div class="form-group">
                        <div class="custom-file">
                            {!! Form::label('banner_' . $key, 'Choose file...', ['class' => 'custom-file-label']) !!}
                            {!! Form::file('image', ['class' => 'custom-file-input banner-file', 'id' => 'banner_' . $key, 'accept' => 'image/png,image/jpeg,image/gif,image/webp']) !!}
                        </div>
                        @if ($banner->image)
                            <div class="form-check mt-2">
                                {!! Form::checkbox('remove_image', 1, false, ['class' => 'form-check-input', 'id' => 'removeBanner_' . $key]) !!}
                                {!! Form::label('removeBanner_' . $key, 'Remove current image', ['class' => 'form-check-label']) !!}
                            </div>
                        @endif
                    </div>
                    <div class="d-flex align-items-end justify-content-between">
                        <div class="form-group mb-0 mr-3">
                            {!! Form::label('bannerPosition_' . $key, 'Keep in view') !!} {!! add_help('Which part of the image stays visible when the banner is cropped to fit the header.') !!}
                            {!! Form::select('position', App\Models\SiteBanner::POSITIONS, $banner->position, ['class' => 'form-control banner-position', 'id' => 'bannerPosition_' . $key]) !!}
                        </div>
                        {!! Form::submit('Save', ['class' => 'btn btn-primary']) !!}
                    </div>
                </div>
            </div>
            {!! Form::close() !!}
        @endforeach
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // The preview follows the chosen file and position before saving
        document.querySelectorAll('.banner-form').forEach(function(form) {
            var preview = form.querySelector('.banner-preview');
            var position = form.querySelector('.banner-position');
            function update() {
                preview.style.backgroundPosition = 'center ' + position.value;
            }
            form.querySelector('.banner-file').addEventListener('change', function() {
                if (this.files && this.files[0]) {
                    preview.style.backgroundImage = 'url("' + URL.createObjectURL(this.files[0]) + '")';
                    preview.innerHTML = '';
                }
            });
            position.addEventListener('change', update);
            update();
        });
    });
</script>
