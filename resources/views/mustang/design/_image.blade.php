<div class="card mb-3 design-section" id="section-image" data-title="{{ $request->isRegistration ? 'Registration Artwork' : 'Masterlist Image' }}">
    <div class="card-header">
        <h2>{{ $request->isRegistration ? 'Registration Artwork' : 'Masterlist Image' }}</h2>
    </div>
    <div class="card-body">
        @include('mustang.design._messages', ['section' => 'image'])

        @php $canEdit = $request->status == 'Draft' && $request->user_id == Auth::user()->id; @endphp

        @if ($request->has_image || $request->registered_name)
            <div class="card mb-3">
                @if ($request->has_image)
                    <div class="card-body text-center">
                        <a href="{{ $request->imageUrl }}?v={{ $request->updated_at->timestamp }}" data-lightbox="entry" data-title="Request #{{ $request->id }}"><img src="{{ $request->imageUrl }}?v={{ $request->updated_at->timestamp }}"
                                class="mw-100 request-art" alt="Artwork for request {{ $request->id }}" /></a>
                        <div class="small text-muted mt-2">The thumbnail is made from the whole picture.</div>
                    </div>
                @endif
                @if (!$canEdit)
                    <div class="card-body border-top">
                        @if ($request->isRegistration)
                            <div class="row mb-2">
                                <div class="col-4">
                                    <h5>Registered Title</h5>
                                </div>
                                <div class="col-8">{{ $request->registered_name ?? 'None chosen' }}</div>
                            </div>
                        @else
                            <div class="row">
                                <div class="col-4">
                                    <h5>Design</h5>
                                </div>
                                <div class="col-8">
                                    @foreach ($request->designers as $designer)
                                        <div>{!! $designer->displayLink() !!}</div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                        <div class="row">
                            <div class="col-4">
                                <h5>Art</h5>
                            </div>
                            <div class="col-8">
                                @foreach ($request->artists as $artist)
                                    <div>{!! $artist->displayLink() !!}</div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        @endif

        @if ($canEdit || ($request->status == 'Pending' && Auth::user()->hasPower('manage_mustangs')))
            @if ($canEdit)
                @if ($request->isRegistration)
                    <p>Choose your mustang's Registered Title and upload the artwork for its Registration tab. Once staff approve it, the artwork opens first on its page. The masterlist keeps showing the base artwork, and the
                        traits don't change. Only upload art you're allowed to use, and credit the artist.</p>
                @else
                    <p>Select the image you would like to use on the masterlist. Its thumbnail is made from the whole picture. Please only upload images that you are allowed to use AND are able to credit to the artist!</p>
                @endif
            @else
                <p>As a staff member, you may correct the credits, but not the image{{ $request->isRegistration ? ' or the title' : '' }}. To ask for changes, use Cancel at the bottom of the page to send the request back.</p>
            @endif
            {{-- While it's a draft, the whole page is one form --}}
            @unless ($canEdit)
                {!! Form::open(['url' => 'designs/' . $request->id . '/image']) !!}
            @endunless
            @if ($canEdit)
                @if ($request->isRegistration)
                    <div class="form-group">
                        {!! Form::label('registered_name', 'Registered Title') !!} {!! add_help('Your mustang\'s full official title. No two mustangs can share one.') !!}
                        {!! Form::text('registered_name', old('registered_name', $request->registered_name), ['class' => 'form-control', 'maxlength' => 100]) !!}
                    </div>
                @endif
                <div class="form-group">
                    {!! Form::label('image', $request->isRegistration ? 'Artwork' : 'Image') !!} {!! add_help('PNG, JPG or GIF. The whole picture is used, including for the thumbnail. Note that the image is not protected in any way, so take precautions to avoid art theft.') !!}
                    <div class="custom-file">
                        {!! Form::label('image', $request->has_image ? 'Choose a new file (optional)...' : 'Choose file...', ['class' => 'custom-file-label']) !!}
                        {!! Form::file('image', ['class' => 'custom-file-input', 'id' => 'mainImage', 'accept' => 'image/png,image/jpeg,image/gif']) !!}
                    </div>
                    <div class="small text-muted mt-1">{{ $request->isRegistration ? 'Any size.' : 'Must be exactly ' . App\Models\Mustang\MustangImage::ART_WIDTH . ' x ' . App\Models\Mustang\MustangImage::ART_HEIGHT . ' pixels, up to 20MB.' }}</div>
                </div>
                @if ($request->isRegistration)
                    <div class="form-group">
                        {!! Form::hidden('show_background', 0) !!}
                        <div class="custom-control custom-checkbox">
                            {!! Form::checkbox('show_background', 1, old('show_background', $request->show_background), ['class' => 'custom-control-input', 'id' => 'showBackground']) !!}
                            {!! Form::label('showBackground', 'Show my mustang\'s background behind this artwork', ['class' => 'custom-control-label']) !!}
                        </div>
                        <div class="small text-muted">Turn this off if your artwork has its own background.</div>
                    </div>
                @endif
            @endif
            <p>
                This section is for crediting the {{ $request->isRegistration ? 'artist' : 'image creators' }}. The first box is for their on-site username (if any). The second is for a link to them if they don't have an account on the site.
            </p>
            @unless ($request->isRegistration)
                <div class="form-group">
                    {!! Form::label('Designer(s)') !!}
                    <div id="designerList">
                        <?php $designerCount = count($request->designers); ?>
                        @foreach ($request->designers as $count => $designer)
                            <div class="mb-2 d-flex">
                                {!! Form::select('designer_id[' . $designer->id . ']', $users, $designer->user_id, ['class' => 'form-control mr-2 selectize', 'placeholder' => 'Select a Designer']) !!}
                                {!! Form::text('designer_url[' . $designer->id . ']', $designer->url, ['class' => 'form-control mr-2', 'placeholder' => 'Designer URL']) !!}
                                <a href="#" class="add-designer btn btn-link" data-toggle="tooltip" title="Add another designer" @if ($count != $designerCount - 1) style="visibility: hidden;" @endif>+</a>
                            </div>
                        @endforeach
                        @if (!count($request->designers))
                            <div class="mb-2 d-flex">
                                {!! Form::select('designer_id[]', $users, null, ['class' => 'form-control mr-2 selectize', 'placeholder' => 'Select a Designer']) !!}
                                {!! Form::text('designer_url[]', null, ['class' => 'form-control mr-2', 'placeholder' => 'Designer URL']) !!}
                                <a href="#" class="add-designer btn btn-link" data-toggle="tooltip" title="Add another designer">+</a>
                            </div>
                        @endif
                    </div>
                </div>
            @endunless
            <div class="form-group">
                {!! Form::label('Artist(s)') !!}
                <div id="artistList">
                    <?php $artistCount = count($request->artists); ?>
                    @foreach ($request->artists as $count => $artist)
                        <div class="mb-2 d-flex">
                            {!! Form::select('artist_id[' . $artist->id . ']', $users, $artist->user_id, ['class' => 'form-control mr-2 selectize', 'placeholder' => 'Select an Artist']) !!}
                            {!! Form::text('artist_url[' . $artist->id . ']', $artist->url, ['class' => 'form-control mr-2', 'placeholder' => 'Artist URL']) !!}
                            <a href="#" class="add-artist btn btn-link" data-toggle="tooltip" title="Add another artist" @if ($count != $artistCount - 1) style="visibility: hidden;" @endif>+</a>
                        </div>
                    @endforeach
                    @if (!count($request->artists))
                        <div class="mb-2 d-flex">
                            {!! Form::select('artist_id[]', $users, null, ['class' => 'form-control mr-2 selectize', 'placeholder' => 'Select an Artist']) !!}
                            {!! Form::text('artist_url[]', null, ['class' => 'form-control mr-2', 'placeholder' => 'Artist URL']) !!}
                            <a href="#" class="add-artist btn btn-link" data-toggle="tooltip" title="Add another artist">+</a>
                        </div>
                    @endif
                </div>
            </div>
            <div class="text-right">
                {!! Form::button('Save', ['type' => 'submit', 'class' => 'btn btn-primary', 'name' => 'section', 'value' => 'image']) !!}
            </div>
            @unless ($canEdit)
                {!! Form::close() !!}
            @endunless
        @endif

        <div class="designer-row hide mb-2">
            {!! Form::select('designer_id[]', $users, null, ['class' => 'form-control mr-2 designer-select', 'placeholder' => 'Select a Designer']) !!}
            {!! Form::text('designer_url[]', null, ['class' => 'form-control mr-2', 'placeholder' => 'Designer URL']) !!}
            <a href="#" class="add-designer btn btn-link" data-toggle="tooltip" title="Add another designer">+</a>
        </div>
        <div class="artist-row hide mb-2">
            {!! Form::select('artist_id[]', $users, null, ['class' => 'form-control mr-2 artist-select', 'placeholder' => 'Select an Artist']) !!}
            {!! Form::text('artist_url[]', null, ['class' => 'form-control mr-2', 'placeholder' => 'Artist URL']) !!}
            <a href="#" class="add-artist btn btn-link mb-2" data-toggle="tooltip" title="Add another artist">+</a>
        </div>
    </div>
</div>
