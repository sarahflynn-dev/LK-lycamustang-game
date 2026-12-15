{{-- A Facility's name and art. Used to open one (My Herd) and to change an open one (My Mustangs) --}}
@php $chosenArt = (int) old('facility_submission_id', Auth::user()->settings->facility_submission_id); @endphp
<div class="form-group">
    {!! Form::label('facility_name', 'Facility Name') !!}
    {!! Form::text('facility_name', old('facility_name', Auth::user()->settings->facility_name), ['class' => 'form-control', 'maxlength' => 50, 'required', 'autocomplete' => 'off']) !!}
</div>
<div class="form-group">
    <label>Facility Art</label>
    <p class="small text-muted mb-2">
        Choose one of your accepted pieces from the <a href="{{ $facilityGallery->url }}">{{ $facilityGallery->name }}</a> gallery, including pieces you're credited on as a collaborator.
    </p>
    <div class="facility-art-choices">
        @foreach ($facilityChoices as $piece)
            <label class="facility-art-choice">
                <input type="radio" name="facility_submission_id" value="{{ $piece->id }}" required @checked($chosenArt == $piece->id) />
                <span class="facility-art-card">
                    @if ($piece->hash)
                        <img src="{{ $piece->thumbnailUrl }}" alt="{{ $piece->title }}" />
                    @endif
                    <span class="facility-art-title">{{ $piece->title }}</span>
                </span>
            </label>
        @endforeach
    </div>
</div>
