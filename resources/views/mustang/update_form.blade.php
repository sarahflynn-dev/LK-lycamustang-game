@extends('mustang.layout', ['isGeno' => $mustang->is_geno])

@section('profile-title')
    {{ $mustang->is_geno ? 'Geno Approval' : 'Registration' }} for {{ $mustang->fullName }}
@endsection

@section('meta-img')
    {{ $mustang->image->thumbnailUrl }}
@endsection

@section('profile-content')
    @if ($mustang->is_geno)
        {!! breadcrumbs(['Geno Masterlist' => 'genos', $mustang->fullName => $mustang->url, $mustang->is_geno ? 'Geno Approval' : 'Registration' => $mustang->url . '/approval']) !!}
    @else
        {!! breadcrumbs([
            $mustang->category->masterlist_sub_id ? $mustang->category->sublist->name . ' Masterlist' : 'Discovered Mustangs' => $mustang->category->masterlist_sub_id ? 'sublist/' . $mustang->category->sublist->key : 'masterlist',
            $mustang->fullName => $mustang->url,
            $mustang->is_geno ? 'Geno Approval' : 'Registration' => $mustang->url . '/approval',
        ]) !!}
    @endif

    @include('mustang._header', ['mustang' => $mustang])

    <h3>
        {{ $mustang->is_geno ? 'Geno Approval' : 'Registration' }} Request
    </h3>
    @if (!$queueOpen)
        <div class="alert alert-danger">
            The {{ $mustang->is_geno ? 'Geno approval' : 'registration' }} queue is currently closed. You cannot submit a new approval request at this time.
        </div>
    @elseif(!$request)
        <p>No {{ $mustang->is_geno ? 'Geno approval' : 'registration' }} request found. Would you like to create one?</p>
        @if ($mustang->is_geno)
            <p>This will prepare a request to approve your Geno's design, which will allow you to upload a new masterlist image, list their new traits and spend items/currency on the design. You will be able to edit the contents of your
                request as much as you like before submission. Staff will be able to view the draft and provide feedback. </p>
        @else
            @php [$feeCurrency, $fee] = $mustang->registrationFee; @endphp
            <p>Registration gives your mustang its Registered Title and artwork for the Registration tab on its page, which opens first. The masterlist keeps showing the base artwork, and the traits don't change.
                {{ $mustang->registration_image_id ? 'Registering again replaces the current title and artwork once staff approve it.' : '' }}</p>
            <p>You can edit the draft as much as you like before submitting it, and staff can view it to give feedback.
                @if ($fee > 0 && $feeCurrency)
                    Submitting costs {!! $feeCurrency->display($fee) !!}, which is refunded if staff reject it or send it back.
                @endif
            </p>
        @endif
        {!! Form::open(['url' => $mustang->is_geno ? 'geno/' . $mustang->id . '/approval' : 'mustang/' . $mustang->slug . '/approval']) !!}
        <div class="text-right">
            {!! Form::submit('Create Request', ['class' => 'btn btn-primary']) !!}
        </div>
        {!! Form::close() !!}
    @else
        <p>You have a {{ $mustang->is_geno ? 'Geno approval' : 'registration' }} request {{ $request->status == 'Draft' ? 'that has not been submitted' : 'awaiting approval' }}. <a href="{{ $request->url }}">Click here to view
                {{ $request->status == 'Draft' ? 'and edit ' : '' }}it.</a></p>
    @endif
@endsection

@section('scripts')
    @parent
    @include('widgets._image_upload_js')
    <script>
        $(document).ready(function() {});
    </script>
@endsection
