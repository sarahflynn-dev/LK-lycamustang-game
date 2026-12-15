@extends('home.layout')

@section('home-title')
    New Entry
@endsection

@section('home-content')
    @if ($isClaim)
        {!! breadcrumbs(['Claims' => 'claims', 'New Claim' => 'claims/new']) !!}
    @else
        {!! breadcrumbs(['Mission Entries' => 'submissions', 'New Entry' => 'submissions/new']) !!}
    @endif

    <h1>
        @if ($isClaim)
            Claims Closed
        @else
            {!! breadcrumbs(['Mission Entries' => 'submissions', 'New Entry' => 'submissions/new']) !!}
        @endif
    </h1>

    {!! Form::open(['url' => $isClaim ? 'claims/new' : 'submissions/new', 'id' => 'submissionForm']) !!}
    @if (!$isClaim)
        <div class="form-group">
            {!! Form::label('mission_id', 'Mission') !!}
            {!! Form::select('mission_id', $missions, null, ['class' => 'form-control selectize', 'id' => 'mission', 'placeholder' => '']) !!}
        </div>
    @endif
    <div class="form-group">
        {!! Form::label('url', $isClaim ? 'URL' : 'Entry URL') !!}
        @if ($isClaim)
            {!! add_help('Enter a URL relevant to your claim (for example, a comment proving you may make this claim). This field cannot be left blank.') !!}
        @else
            {!! add_help('Enter the URL of your entry (whether uploaded to dA or some other hosting service). This field cannot be left blank.') !!}
        @endif
        {!! Form::text('url', null, ['class' => 'form-control', 'required']) !!}
    </div>
    <div class="form-group">
        {!! Form::label('comments', 'Comments (Optional)') !!} {!! add_help('Enter a comment for your ' . ($isClaim ? 'claim' : 'entry') . ' (no HTML). This will be viewed by the mods when reviewing your ' . ($isClaim ? 'claim' : 'entry') . '.') !!}
        {!! Form::textarea('comments', null, ['class' => 'form-control']) !!}
    </div>

    <h2>Rewards</h2>
    @if ($isClaim)
        <p>Select the rewards you would like to claim.</p>
    @else
        <p>Note that any rewards added here are <u>in addition</u> to the default mission rewards. If you do not require any additional rewards, you can leave this blank.</p>
    @endif
    @include('widgets._loot_select', ['loots' => null, 'showLootTables' => false])
    @if (!$isClaim)
        <div id="rewards" class="mb-3"></div>
    @endif

    <h2>Mustangs</h2>
    @if ($isClaim)
        <p>If there are mustang-specific rewards you would like to claim, attach them here. Otherwise, this section can be left blank.</p>
    @endif
    <div id="mustangs" class="mb-3">
    </div>
    <div class="text-right mb-3">
        <a href="#" class="btn btn-outline-info" id="addMustang">Add Mustang</a>
    </div>

    <div class="text-right">
        <a href="#" class="btn btn-primary" id="submitButton">Submit</a>
    </div>
    {!! Form::close() !!}

    @include('widgets._mustang_select', [
        'mustangCurrencies' => \App\Models\Currency\Currency::where('is_mustang_owned', 1)->orderBy('sort_mustang', 'DESC')->pluck('name', 'id'),
    ])
    @include('widgets._loot_select_row', ['showLootTables' => false])


    <div class="modal fade" id="confirmationModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <span class="modal-title h5 mb-0">Confirm {{ $isClaim ? 'Claim' : 'Entry' }}</span>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <p>This will submit the form and put it into the {{ $isClaim ? 'claims' : 'mission' }} approval queue. You will not be able to edit the contents after the {{ $isClaim ? 'claim' : 'entry' }} has been made. Click the Confirm
                        button to complete the {{ $isClaim ? 'claim' : 'entry' }}.</p>
                    <div class="text-right">
                        <a href="#" id="formSubmit" class="btn btn-primary">Confirm</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
