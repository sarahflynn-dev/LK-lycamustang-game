{{-- The background behind a mustang's or character's art. $wearer is either one --}}
@php
    $applied = $wearer
        ->background()
        ->with('stack.item')
        ->first();
    $isOwner = Auth::check() && Auth::user()->id == $wearer->user_id;
    $canManage = $isOwner || (Auth::check() && Auth::user()->hasPower('manage_mustangs'));
@endphp
@if ($applied || $isOwner)
    <div class="card mb-3" id="background">
        {{-- A character's page has card headers. A mustang's has plain headings --}}
        @if ($wearer::wearerType() == 'character')
            <div class="card-header">
                <h2 class="h4 mb-0">Background</h2>
            </div>
        @endif
        <div class="card-body">
            @if ($wearer::wearerType() != 'character')
                <h4>Background</h4>
            @endif
            @include('equipment._background_body')
        </div>
    </div>
@endif
