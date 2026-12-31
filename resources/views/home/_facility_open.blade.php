{{-- Asking staff to open a Facility --}}
<h2>Open a Facility</h2>
<p>To open a Facility, name it and link a piece of your art from the Facilities gallery. It opens once staff approve your art. Your herd's name will be hidden while your Facility is open. You can close it again later, and you keep all your mustangs if you do.</p>
@if ($facilityRequest?->status == 'Rejected')
    <div class="alert alert-warning">Your art for {{ $facilityRequest->title }} wasn't accepted{{ $facilityRequest->staff_comments ? ': ' . $facilityRequest->staff_comments : '.' }} You can send another piece.</div>
@endif
@if ($facilityRequest?->status == 'Pending')
    <div class="alert alert-info">
        <strong>{{ $facilityRequest->title }}</strong> is waiting for staff to approve your art{!! $facilityRequest->submission ? ', <a href="' . $facilityRequest->submission->url . '">' . e($facilityRequest->submission->title) . '</a>' : '' !!}.
    </div>
    {!! Form::open(['url' => 'mustangs/facility/cancel/' . $facilityRequest->id]) !!}
    {!! Form::submit('Take It Back', ['class' => 'btn btn-secondary']) !!}
    {!! Form::close() !!}
@elseif (!$facilityGallery)
    <div class="alert alert-secondary">Facilities can't be opened yet. Staff haven't chosen the Facilities gallery.</div>
@elseif ($facilityChoices->isEmpty())
    <div class="alert alert-secondary">
        You don't have any art in the <a href="{{ $facilityGallery->url }}">{{ $facilityGallery->name }}</a> gallery yet. Once a piece you submitted or collaborated on is there, you can open a Facility.
    </div>
    <button type="button" class="btn btn-primary" disabled>Open a Facility</button>
@else
    {!! Form::open(['url' => 'mustangs/facility']) !!}
    {!! Form::hidden('open', 1) !!}
    @include('home._facility_form')
    {!! Form::submit('Send for Approval', ['class' => 'btn btn-primary']) !!}
    {!! Form::close() !!}
@endif
