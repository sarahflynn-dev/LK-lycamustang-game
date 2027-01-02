<div class="card mb-3 design-section" id="section-comments" data-title="Comments">
    <div class="card-header">
        <h2>Comments</h2>
    </div>
    <div class="card-body">
        @include('mustang.design._messages', ['section' => 'comments'])

        @if ($request->status == 'Draft' && $request->user_id == Auth::user()->id)
            <p>Enter an optional comment about your submission (e.g. calculations) that staff will consider when reviewing your request. If you don't have a comment, leave this section as it is.</p>
            <div class="form-group">
                {!! Form::label('Comments (Optional)') !!}
                {!! Form::textarea('comments', $request->comments, ['class' => 'form-control']) !!}
            </div>
            <div class="text-right">
                {!! Form::button('Save', ['type' => 'submit', 'class' => 'btn btn-primary', 'name' => 'section', 'value' => 'comments']) !!}
            </div>
        @else
            <div class="card">
                <div class="card-body">
                    {!! nl2br(htmlentities($request->comments)) !!}
                </div>
            </div>
        @endif
    </div>
</div>
