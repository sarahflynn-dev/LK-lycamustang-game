{{-- The names and height every mustang needs. $mustang is null when creating. Edit Stats leaves out the height (withHeight false), since it is edited in Edit Traits. Approving a Geno fills in the $height the player chose, and it can be left empty (heightOptional) --}}
@php
    $withHeight ??= true;
    $heightOptional ??= false;
@endphp
<div class="row">
    <div class="col-md-4 form-group">
        {!! Form::label('name', 'Name') !!} {!! add_help('What the mustang is called day to day. The owner can change this.') !!}
        {!! Form::text('name', $mustang?->name, ['class' => 'form-control', 'maxlength' => 100, 'required']) !!}
    </div>
    <div class="{{ $withHeight ? 'col-md-5' : 'col-md-8' }} form-group">
        {!! Form::label('registered_name', 'Registered Title') !!} {!! add_help('The mustang\'s full official title. No two mustangs can share one. Optional: owners usually choose it through Registration.') !!}
        {!! Form::text('registered_name', $mustang?->registered_name, ['class' => 'form-control', 'maxlength' => 100]) !!}
    </div>
    @if ($withHeight)
        <div class="col-md-3 form-group">
            {!! Form::label('height', $heightOptional ? 'Height (Optional)' : 'Height') !!} {!! add_help('In hands. The number after the dot is inches, so 15.3hh is followed by 16.0hh. Only staff can change this.') !!}
            {!! Form::select('height', App\Models\Mustang\Mustang::heights(), $height ?? $mustang?->height, ['class' => 'form-control', 'placeholder' => 'Select Height'] + ($heightOptional ? [] : ['required'])) !!}
        </div>
    @endif
</div>
