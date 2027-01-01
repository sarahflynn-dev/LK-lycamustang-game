<div class="card mb-3 design-section" id="section-comments" data-title="Comments">
    <div class="card-header">
        <h2>Comments</h2>
    </div>
    <div class="card-body">
        {{-- After saving, the message shows here instead of at the top of the page --}}
        @if (session('design_section') == 'comments')
            @include('flash::message')
        @endif

        @if ($request->status == 'Draft' && $request->user_id == Auth::user()->id)
            <p>Enter an optional comment about your submission (e.g. calculations) that staff will consider when reviewing your request. If you don't have a comment, click the Save button once to mark this section complete regardless.</p>
            {!! Form::open(['url' => 'designs/' . $request->id . '/comments']) !!}
            <div class="form-group">
                {!! Form::label('Comments (Optional)') !!}
                {!! Form::textarea('comments', $request->comments, ['class' => 'form-control']) !!}
            </div>
            <div class="text-right">
                {!! Form::submit('Save', ['class' => 'btn btn-primary']) !!}
            </div>
            {!! Form::close() !!}
        @else
            <div class="card">
                <div class="card-body">
                    {!! nl2br(htmlentities($request->comments)) !!}
                </div>
            </div>
        @endif
    </div>
</div>
