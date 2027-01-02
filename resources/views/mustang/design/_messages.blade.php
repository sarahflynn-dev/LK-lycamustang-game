{{-- After saving, the result shows by the button that was used, and any problem shows in its own section --}}
@if (session('design_section') == $section)
    @include('flash::message')
@endif
@foreach (session('design_errors')[$section] ?? [] as $error)
    <div class="alert alert-danger" role="alert">{!! $error !!}</div>
@endforeach
