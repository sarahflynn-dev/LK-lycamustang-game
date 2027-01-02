@extends('mustang.design.layout')

@section('design-title')
    Request (#{{ $request->id }})
@endsection

@section('design-content')
    {!! breadcrumbs(['Design Approvals' => 'designs', 'Request (#' . $request->id . ')' => 'designs/' . $request->id]) !!}

    @include('mustang.design._header', ['request' => $request])

    @php $canEdit = $request->status == 'Draft' && $request->user_id == Auth::user()->id; @endphp
    {{-- A draft is one form, so every Save button saves all of its sections --}}
    @if ($canEdit)
        {!! Form::open(['url' => 'designs/' . $request->id . '/save', 'files' => true, 'id' => 'designForm']) !!}
    @endif

    @include('mustang.design._image')

    @unless ($request->isRegistration)
        @include('mustang.design._features')
    @endunless

    @include('mustang.design._addons')

    @include('mustang.design._comments')

    @if ($canEdit)
        {!! Form::close() !!}
    @endif

    <div class="card mb-3" id="section-actions">
        <div class="card-header">
            <h2>{{ $request->status == 'Draft' ? 'Submit' : 'Status' }}</h2>
        </div>
        <div class="card-body">
            @include('mustang.design._messages', ['section' => 'actions'])

            @if ($request->status == 'Draft')
                <p>
                    This request has not been submitted to the approval queue yet.
                    @if ($request->user_id == Auth::user()->id)
                        Staff members are able to view this page when provided with a direct link. Every Save button saves the whole page, so you only need to press one.
                    @else
                        As a staff member with the ability to edit the masterlist, you can view the details of the request above.
                    @endif
                </p>
                @if ($request->user_id == Auth::user()->id)
                    @if ($request->isComplete)
                        <div class="text-right">
                            <button class="btn btn-outline-danger delete-button">Delete Request</button>
                            <button type="submit" form="designForm" name="section" value="actions" class="btn btn-primary">Save All</button>
                            <a href="#" class="btn btn-outline-primary submit-button">Submit Request</a>
                        </div>
                    @else
                        <p class="text-danger">{{ $request->missing ? 'This still needs ' . implode(' and ', $request->missing) . '.' : 'This hasn\'t been saved yet.' }} Once it's saved, you can submit it.</p>
                        <div class="text-right">
                            <button class="btn btn-outline-danger delete-button">Delete Request</button>
                            <button type="submit" form="designForm" name="section" value="actions" class="btn btn-primary">Save All</button>
                            <button class="btn btn-outline-primary" disabled>Submit Request</button>
                        </div>
                    @endif
                @endif
            @elseif($request->status == 'Pending')
                @if ($request->fee_amount && $request->feeCurrency)
                    <p>A fee of {!! $request->feeCurrency->display($request->fee_amount) !!} was paid. It's refunded if the request is rejected or sent back.</p>
                @endif
                <p>
                    This request is in the approval queue.
                    @if (!Auth::user()->hasPower('manage_mustangs'))
                        Please wait for it to be processed.
                    @else
                        As a staff member with the ability to edit the masterlist, you can view the details of the request. {{ $request->isRegistration ? 'You can only edit certain parts of it.' : 'You can correct the Geno\'s details when you approve it.' }}
                    @endif
                </p>
                @if (Auth::user()->hasPower('manage_mustangs'))
                    <div class="card mb-3">
                        <div class="card-body">
                            <a href="#" class="btn btn-outline-secondary process-button btn-sm float-right" data-action="cancel">Cancel</a>
                            <strong class="text-secondary">Cancelling</strong> the request returns it to its draft status, allowing the user to make further edits.
                        </div>
                    </div>
                    <div class="card mb-3">
                        <div class="card-body">
                            <a href="#" class="btn btn-outline-success process-button btn-sm float-right" data-action="approve">Approve</a>
                            <strong class="text-success">Approving</strong> {{ $request->isRegistration ? 'gives the mustang its new Registered Title and Registration artwork.' : 'the request creates the update.' }}
                        </div>
                    </div>
                    <div class="card">
                        <div class="card-body">
                            <a href="#" class="btn btn-outline-danger process-button btn-sm float-right" data-action="reject">Reject</a>
                            <strong class="text-danger">Rejecting</strong> the update returns any attached items{{ $request->fee_amount ? ' and the fee' : '' }}, and the user may not edit it any more.
                        </div>
                    </div>
                @endif
            @elseif($request->status == 'Approved')
                <p>This request has been approved. The data is preserved as a record of this submission.</p>
            @else
                <p>This request was rejected and can't be edited any more.</p>
            @endif
        </div>
    </div>
@endsection

@section('scripts')
    @parent
    @include('widgets._image_upload_js')
    @include('widgets._bank_select_row', ['owners' => [Auth::user(), $request->mustang]])
    @include('widgets._inventory_select_js', ['readOnly' => true])
    @include('widgets._bank_select_js', [])
    <script>
        $(document).ready(function() {
            // Before submitting, ask about anything that was changed but not saved
            var $sections = $('#designForm .design-section');

            function sectionState(section) {
                return $(section).find(':input').serialize() + $(section).find('input[type=file]').map(function() {
                    return this.value;
                }).get().join();
            }

            function leaveUnsaved() {
                var unsaved = $sections.filter(function() {
                    return sectionState(this) !== $(this).data('saved');
                }).map(function() {
                    return $(this).data('title');
                }).get();

                return !unsaved.length || confirm('You have unsaved changes in: ' + unsaved.join(', ') + '. Submit without them?');
            }

            $sections.each(function() {
                $(this).data('saved', sectionState(this));
            });

            $('#species').on('change', function() {
                $.ajax({
                    type: "GET",
                    url: "{{ url('designs/traits/subtype') }}?species=" + $(this).val() + "&id={{ $request->id }}",
                    dataType: "text"
                }).done(function(res) {
                    $("#subtypes").html(res);
                }).fail(function(jqXHR, textStatus, errorThrown) {
                    alert("AJAX call failed: " + textStatus + ", " + errorThrown);
                });
            });

            @if ($request->user_id == Auth::user()->id && $request->status == 'Draft')
                $('.submit-button').on('click', function(e) {
                    e.preventDefault();
                    if (!leaveUnsaved()) return;
                    loadModal("{{ url('designs/' . $request->id . '/confirm/') }}", 'Confirm Submission');
                });
                $('.delete-button').on('click', function(e) {
                    e.preventDefault();
                    loadModal("{{ url('designs/' . $request->id . '/delete/') }}", 'Delete Submission');
                });
            @endif

            @if (Auth::user()->hasPower('manage_mustangs'))
                $('.process-button').on('click', function(e) {
                    e.preventDefault();
                    loadModal("{{ url('admin/designs/edit/' . $request->id) }}/" + $(this).data('action'), 'Confirm Action');
                });
            @endif
        });
    </script>
@endsection
