{{-- The names and height every mustang needs. $mustang is null when creating --}}
<div class="row">
    <div class="col-md-4 form-group">
        {!! Form::label('name', 'Name') !!} {!! add_help('What the mustang is called day to day. The owner can change this.') !!}
        {!! Form::text('name', $mustang?->name, ['class' => 'form-control', 'maxlength' => 100, 'required']) !!}
    </div>
    <div class="col-md-5 form-group">
        {!! Form::label('registered_name', 'Registered Title') !!} {!! add_help('The mustang\'s full official title. No two mustangs can share one. Optional: owners usually choose it through Registration.') !!}
        {!! Form::text('registered_name', $mustang?->registered_name, ['class' => 'form-control', 'maxlength' => 100]) !!}
    </div>
    <div class="col-md-3 form-group">
        {!! Form::label('height', 'Height') !!} {!! add_help('In hands. The number after the dot is inches, so 15.3hh is followed by 16.0hh. Only staff can change this.') !!}
        {!! Form::select('height', App\Models\Mustang\Mustang::heights(), $mustang?->height, ['class' => 'form-control', 'placeholder' => 'Select Height', 'required']) !!}
    </div>
</div>
