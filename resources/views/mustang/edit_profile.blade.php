@extends('mustang.layout', ['isGeno' => $mustang->is_geno])

@section('profile-title')
    Editing {{ $mustang->fullName }}'s Profile
@endsection

@section('meta-img')
    {{ $mustang->image->thumbnailUrl }}
@endsection

@section('profile-content')
    @if ($mustang->is_geno)
        {!! breadcrumbs(['Geno Masterlist' => 'genos', $mustang->fullName => $mustang->url, 'Editing Profile' => $mustang->url . '/profile/edit']) !!}
    @else
        {!! breadcrumbs([
            $mustang->category->masterlist_sub_id ? $mustang->category->sublist->name . ' Masterlist' : 'Discovered Mustangs' => $mustang->category->masterlist_sub_id ? 'sublist/' . $mustang->category->sublist->key : 'masterlist',
            $mustang->fullName => $mustang->url,
            'Editing Profile' => $mustang->url . '/profile/edit',
        ]) !!}
    @endif

    @include('mustang._header', ['mustang' => $mustang])

    @if ($mustang->user_id != Auth::user()->id)
        <div class="alert alert-warning">
            You are editing this mustang as a staff member.
        </div>
    @endif

    {!! Form::open(['url' => $mustang->url . '/profile/edit']) !!}
    @if (!$mustang->is_geno)
        <div class="row">
            <div class="col-md-6 form-group">
                {!! Form::label('name', 'Name') !!} {!! add_help('What your mustang is called day to day.') !!}
                {!! Form::text('name', $mustang->name, ['class' => 'form-control', 'maxlength' => 100, 'required']) !!}
            </div>
            <div class="col-md-6 form-group">
                <div class="mb-2">Registered Title {!! add_help('The full official title. It\'s chosen through Registration, which staff approve.') !!}</div>
                <div>
                    {!! $mustang->registered_name ? e($mustang->registered_name) : '<span class="text-muted">Not registered yet</span>' !!}
                    @if ($mustang->user_id == Auth::user()->id)
                        <a href="{{ $mustang->url . '/approval' }}" class="ml-1">{{ $mustang->registered_name ? 'Update Registration' : 'Register' }}</a>
                    @endif
                </div>
            </div>
        </div>
        @if (Auth::user()->hasPower('manage_mustangs'))
            {{-- Staff only: the mustang's number and code (its ID and page address) --}}
            <div class="row">
                <div class="col-md-6 form-group">
                    {!! Form::label('number', 'Number') !!} {!! add_help('Staff only. Helps identify the mustang, such as 002.') !!}
                    {!! Form::text('number', format_masterlist_number($mustang->number, config('lorekeeper.settings.mustang_number_digits')), ['class' => 'form-control', 'required']) !!}
                </div>
                <div class="col-md-6 form-group">
                    {!! Form::label('slug', 'Mustang Code') !!} {!! add_help('Staff only. The ID shown on the mustang, such as G-002. It must be unique, and is also the page address, so old links to this mustang will stop working if you change it.') !!}
                    {!! Form::text('slug', $mustang->slug, ['class' => 'form-control', 'required']) !!}
                </div>
            </div>
        @endif
        @if (config('lorekeeper.extensions.mustang_TH_profile_link'))
            <div class="form-group">
                {!! Form::label('link', 'Profile Link') !!}
                {!! Form::text('link', $mustang->profile->link, ['class' => 'form-control']) !!}
            </div>
        @endif
    @endif
    @if (!$mustang->is_geno)
        @php
            $artChoices = $mustang->profile->customArtChoices();
            $artType = old('custom_art_type', $mustang->profile->custom_art_type ?: 'none');
        @endphp
        <div class="card mb-3">
            <div class="card-body">
                <h3 class="h5">Custom Art</h3>
                <p class="small text-muted">Shown on your mustang's page in its own tab, which opens first unless the mustang has registration art. The masterlist always shows the base artwork.</p>
                <div class="form-group">
                    {!! Form::label('custom_art_type', 'Custom Art') !!}
                    {!! Form::select('custom_art_type', ['none' => 'None', 'gallery' => 'Gallery', 'link' => 'Custom Link'], $artType, ['class' => 'form-control', 'id' => 'customArtType']) !!}
                </div>
                <div class="form-group custom-art-option" data-type="gallery">
                    @if ($artChoices->count())
                        {!! Form::label('custom_gallery_submission_id', 'Gallery Piece') !!} {!! add_help('Accepted Gallery pictures that feature this mustang. The artist is credited from the piece.') !!}
                        {!! Form::select(
                            'custom_gallery_submission_id',
                            $artChoices->mapWithKeys(fn($piece) => [$piece->id => $piece->title . ' by ' . strip_tags($piece->credits)])->all(),
                            old('custom_gallery_submission_id', $mustang->profile->custom_gallery_submission_id),
                            ['class' => 'form-control', 'placeholder' => 'Choose a piece'],
                        ) !!}
                    @else
                        <p class="text-muted mb-0">There are no Gallery pictures featuring this mustang yet. Once one is accepted, you can choose it here.</p>
                    @endif
                </div>
                <div class="custom-art-option" data-type="link">
                    <div class="row">
                        <div class="col-md-8 form-group">
                            {!! Form::label('custom_art_url', 'Image Link') !!} {!! add_help('The address of the picture itself, starting with https://. If the link stops working, the tab is hidden.') !!}
                            {!! Form::text('custom_art_url', old('custom_art_url', $mustang->profile->custom_art_url), ['class' => 'form-control', 'maxlength' => 500, 'placeholder' => 'https://']) !!}
                        </div>
                        <div class="col-md-4 form-group">
                            {!! Form::label('custom_art_credit', 'Artist') !!}
                            {!! Form::text('custom_art_credit', old('custom_art_credit', $mustang->profile->custom_art_credit), ['class' => 'form-control', 'maxlength' => 100]) !!}
                        </div>
                    </div>
                    <p class="small text-muted mb-0">Only link art you have permission to use, and make sure it stays online.</p>
                </div>
            </div>
        </div>
    @endif
    <div class="form-group">
        {!! Form::label('text', 'Profile Content') !!}
        {!! Form::textarea('text', $mustang->profile->text, ['class' => 'wysiwyg form-control']) !!}
    </div>

    @if ($mustang->user_id == Auth::user()->id)
        @if (!$mustang->is_geno)
            <div class="row">
                <div class="col-md form-group">
                    {!! Form::label('is_gift_art_allowed', 'Allow Gift Art', ['class' => 'form-check-label mb-3']) !!} {!! add_help('This will place the mustang on the list of mustangs that can be drawn for gift art. This does not have any other functionality, but allow users looking for mustangs to draw to find your mustang easily.') !!}
                    {!! Form::select('is_gift_art_allowed', [0 => 'No', 1 => 'Yes', 2 => 'Ask First'], $mustang->is_gift_art_allowed, ['class' => 'form-control user-select']) !!}
                </div>
                <div class="col-md form-group">
                    {!! Form::label('is_gift_writing_allowed', 'Allow Gift Writing', ['class' => 'form-check-label mb-3']) !!} {!! add_help('This will place the mustang on the list of mustangs that can be written about for gift writing. This does not have any other functionality, but allow users looking for mustangs to write about to find your mustang easily.') !!}
                    {!! Form::select('is_gift_writing_allowed', [0 => 'No', 1 => 'Yes', 2 => 'Ask First'], $mustang->is_gift_writing_allowed, ['class' => 'form-control user-select']) !!}
                </div>
            </div>
        @endif
        @if ($mustang->is_tradeable || $mustang->is_sellable)
            <div class="form-group disabled">
                {!! Form::checkbox('is_trading', 1, $mustang->is_trading, ['class' => 'form-check-input', 'data-toggle' => 'toggle']) !!}
                {!! Form::label('is_trading', 'Up For Trade', ['class' => 'form-check-label ml-3']) !!} {!! add_help('This will place the mustang on the list of mustangs that are currently up for trade. This does not have any other functionality, but allow users looking for trades to find your mustang easily.') !!}
            </div>
        @else
            <div class="alert alert-secondary">Cannot be set to "Up for Trade" as mustang cannot be traded or sold.</div>
        @endif
    @endif
    @if ($mustang->user_id != Auth::user()->id)
        <div class="form-group">
            {!! Form::checkbox('alert_user', 1, true, ['class' => 'form-check-input', 'data-toggle' => 'toggle', 'data-onstyle' => 'danger']) !!}
            {!! Form::label('alert_user', 'Notify User', ['class' => 'form-check-label ml-3']) !!} {!! add_help('This will send a notification to the user that their mustang profile has been edited. A notification will not be sent if the mustang is not visible.') !!}
        </div>
    @endif
    <div class="text-right">
        {!! Form::submit('Edit Profile', ['class' => 'btn btn-primary']) !!}
    </div>
    {!! Form::close() !!}

    @if (!$mustang->is_geno)
        <div class="mt-4">
            @include('worldexpansion._home_form', ['model' => $mustang, 'url' => 'mustang/' . $mustang->slug . '/world', 'asStaff' => Auth::user()->hasPower('manage_mustangs')])
        </div>
    @endif

@endsection

@section('scripts')
    @parent
    <script>
        $(document).ready(function() {
            function showArtOption() {
                var type = $('#customArtType').val();
                $('.custom-art-option').each(function() {
                    $(this).toggleClass('hide', $(this).data('type') !== type);
                });
            }
            $('#customArtType').on('change', showArtOption);
            showArtOption();
        });
    </script>
@endsection
