<p>A player can pick one of these when they send a Trail Patrol. It's used up straight away.</p>
<div class="row">
    <div class="col-md-8 form-group">
        {!! Form::label('effect', 'What It Does') !!}
        {!! Form::select('effect', $effects, $tag->getData()['effect'], ['class' => 'form-control', 'placeholder' => 'Pick one', 'required']) !!}
    </div>
    <div class="col-md-4 form-group">
        {!! Form::label('amount', 'Amount') !!}
        {!! Form::number('amount', $tag->getData()['amount'], ['class' => 'form-control', 'min' => 1, 'max' => 500, 'required']) !!}
    </div>
</div>
