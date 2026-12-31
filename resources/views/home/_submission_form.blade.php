@if ($isClaim)
    {{-- Shown when the Geno picked below has no edits left --}}
    <div class="alert alert-warning d-none" id="genoEditsAlert"></div>
@endif
@if ($submission->status == 'Draft')
    {!! Form::open(['url' => $isClaim ? 'claims/edit' : 'submissions/edit', 'id' => 'submissionForm']) !!}
@else
    {!! Form::open(['url' => $isClaim ? 'claims/new' : 'submissions/new', 'id' => 'submissionForm']) !!}
@endif

@if (Auth::check() && $submission->staff_comments && ($submission->user_id == Auth::user()->id || Auth::user()->hasPower('manage_submissions')))
    <h2>Staff Comments ({!! $submission->staff->displayName !!})</h2>
    <div class="card mb-3">
        <div class="card-body">
            @if (isset($submission->parsed_staff_comments))
                {!! $submission->parsed_staff_comments !!}
            @else
                {!! $submission->staff_comments !!}
            @endif
        </div>
    </div>
@endif

@if (!$isClaim)
    @if (Auth::user()->isWildHerd)
        <div class="alert alert-info">
            <p>Your mustangs are a wild herd, so your entry needs to follow these rules:</p>
            @include('home._wild_rules')
        </div>
    @endif
    <div class="form-group">
        {!! Form::label('mission_id', 'Mission') !!} {!! add_help('Missions with requirements you haven\'t met yet aren\'t listed.') !!}
        {!! Form::select('mission_id', $missions, isset($submission->mission_id) ? $submission->mission_id : old('mission_id') ?? Request::get('mission_id'), ['class' => 'form-control selectize', 'id' => 'mission', 'placeholder' => '']) !!}
    </div>
    <div class="form-group">
        {!! Form::label('gallery_submission_id', 'Gallery Piece') !!} {!! add_help('Your newest 100 pieces, including ones you\'re credited on. If your entry is hosted somewhere else, leave this empty and enter its URL below.') !!}
        {!! Form::select('gallery_submission_id', ['' => 'None'] + $pieces->all(), old('gallery_submission_id', $submission->gallery_submission_id), ['class' => 'form-control']) !!}
        <small class="form-text text-muted">Not posted yet? <a href="{{ url('gallery') }}">Submit it to a gallery</a> first, then come back.</small>
    </div>
@endif

<div class="form-group">
    {!! Form::label('url', $isClaim ? 'URL (Optional)' : 'Entry URL (Optional)') !!}
    @if ($isClaim)
        {!! add_help('Enter a URL relevant to your claim (for example, a comment proving you may make this claim).') !!}
    @else
        {!! add_help('Enter the URL of your entry (whether uploaded to dA or some other hosting service).') !!}
    @endif
    {!! Form::text('url', isset($submission->url) ? $submission->url : old('url') ?? Request::get('url'), ['class' => 'form-control', 'required']) !!}
</div>

<div class="form-group">
    {!! Form::label('comments', 'Comments (Optional)') !!} {!! add_help('Enter a comment for your ' . ($isClaim ? 'claim' : 'entry') . ' (no HTML). This will be viewed by the mods when reviewing your ' . ($isClaim ? 'claim' : 'entry') . '.') !!}
    {!! Form::textarea('comments', isset($submission->comments) ? $submission->comments : old('comments') ?? Request::get('comments'), ['class' => 'form-control']) !!}
</div>

@if ($submission->mission_id)
    <div class="mb-3">
        @include('home._mission', ['mission' => $submission->mission, 'staffView' => false])
    </div>
@endif

@if (!$isClaim)
    <div id="characterReward">
        @php
            $rewardMissionId = $submission->mission_id ?? (old('mission_id') ?? Request::get('mission_id'));
        @endphp
        @include('home._character_reward', [
            'mission' => is_numeric($rewardMissionId)
                ? App\Models\Mission\Mission::active()->staffOnly(Auth::user())->find($rewardMissionId)
                : null,
            'selected' => array_values(
                array_filter(
                    (array) old(
                        'character_ids',
                        $submission->id
                            ? $submission->characters()->pluck('character_id')->all()
                            : []))),
        ])
    </div>
@endif

<div class="card mb-3">
    <div class="card-header h2">
        Rewards
    </div>
    <div class="card-body">
        @if ($isClaim)
            <p>Select the rewards you would like to claim.</p>
        @else
            <p>Note that any rewards added here are <u>in addition</u> to the default mission rewards. If you do not require any additional rewards, you can leave this blank.</p>
        @endif

        {{-- previous input --}}
        @if (old('rewardable_type'))
            @php
                $loots = [];
                foreach (old('rewardable_type') as $key => $type) {
                    if (!isset(old('rewardable_id')[$key])) {
                        continue;
                    }
                    $loots[] = (object) [
                        'rewardable_type' => $type,
                        'rewardable_id' => old('rewardable_id')[$key],
                        'quantity' => old('quantity')[$key] ?? 1,
                    ];
                }
            @endphp
        @endif
        @if ($isClaim)
            @include('widgets._loot_select', ['loots' => $submission->id ? $submission->rewards : $loots ?? null, 'showLootTables' => false, 'showRaffles' => true])
        @else
            @include('widgets._loot_select', ['loots' => $submission->id ? $submission->rewards : $loots ?? null, 'showLootTables' => false, 'showRaffles' => false])
        @endif

        @if (!$isClaim)
            <div id="rewards" class="mb-3"></div>
        @endif
    </div>
</div>

<div class="card mb-3">
    <div class="card-header h2">
        <a href="#" class="btn btn-outline-info float-right" id="addMustang">Add Mustang</a>
        Mustangs
    </div>
    <div class="card-body" style="clear:both;">
        @if ($isClaim)
            <p>If there are mustang-specific rewards you would like to claim, attach them here. Otherwise, this section can be left blank.</p>
        @endif
        <div id="mustangs" class="mb-3">
            @foreach ($submission->mustangs as $mustang)
                @include('widgets._mustang_select_entry', [
                    'mustangCurrencies' => $mustangCurrencies,
                    'items' => $items,
                    'tables' => [],
                    'showTables' => false,
                    'mustang' => $mustang,
                    'expanded_rewards' => $expanded_rewards,
                ])
            @endforeach
            @if (old('slug') && !$submission->id)
                @php
                    session()->forget('_old_input.mustang_rewardable_type');
                    session()->forget('_old_input.mustang_rewardable_id');
                    session()->forget('_old_input.mustang_rewardable_quantity');
                @endphp
                @foreach (array_unique(old('slug')) as $slug)
                    @include('widgets._mustang_select_entry', ['mustang' => \App\Models\Mustang\Mustang::where('slug', $slug)->first()])
                @endforeach
            @endif
        </div>
    </div>
</div>

@if ($isClaim)
    @php
        $userGenos = Auth::user()->genos()->get();
        $pickedGeno = old('geno_id', $submission->geno_id);
    @endphp
    <div class="card mb-3">
        <div class="card-header h2">
            Genos
        </div>
        <div class="card-body">
            <p>If this claim edits one of your Genos, pick it here. Each Geno can be edited by {{ \App\Models\Mustang\Mustang::GENO_EDITS }} claims; after that, it needs a design.</p>
            @if ($userGenos->isEmpty())
                <p class="mb-0 text-muted">You don't have any Genos.</p>
            @else
                <select name="geno_id" id="genoSelect" class="form-control">
                    <option value="">No Geno</option>
                    @foreach ($userGenos as $geno)
                        <option value="{{ $geno->id }}" data-left="{{ $geno->genoEditsLeft }}" data-name="{{ $geno->fullName }}" {{ $pickedGeno == $geno->id ? 'selected' : '' }}>
                            {{ $geno->fullName }} (Edits: {{ $geno->genoEditsLeft }}/{{ \App\Models\Mustang\Mustang::GENO_EDITS }})
                        </option>
                    @endforeach
                </select>
            @endif
        </div>
    </div>
@endif

<div class="card mb-3">
    <div class="card-header h2">
        Add-Ons
    </div>
    <div class="card-body">
        <p>If your {{ $isClaim ? 'claim' : 'entry' }} consumes items, attach them here. Otherwise, this section can be left blank. These items will be removed from your inventory but refunded if your {{ $isClaim ? 'claim' : 'entry' }} is
            rejected.</p>
        <div id="addons" class="mb-3">
            @include('widgets._inventory_select', [
                'user' => Auth::user(),
                'inventory' => $inventory,
                'categories' => $categories,
                'selected' => $submission->id ? $submission->getInventory($submission->user) : (old('stack_id') ? array_combine(old('stack_id'), old('stack_quantity')) : []),
                'page' => $page,
            ])
            @include('widgets._bank_select', [
                'owner' => Auth::user(),
                'selected' => $submission->id ? $submission->getCurrencies($submission->user) : (old('currency_id') ? array_combine(old('currency_id')['user-' . Auth::user()->id], old('currency_quantity')['user-' . Auth::user()->id]) : []),
            ])
        </div>
    </div>
</div>

@if ($submission->status == 'Draft')
    <div class="text-right">
        <a href="#" class="btn btn-danger mr-2" id="cancelButton">Delete Draft</a>
        <a href="#" class="btn btn-secondary mr-2" id="draftButton">Save Draft</a>
        <a href="#" class="btn btn-primary" id="confirmButton">Submit</a>
    </div>
@else
    <div class="text-right">
        <a href="#" class="btn btn-secondary mr-2" id="draftButton">Save Draft</a>
        <a href="#" class="btn btn-primary" id="confirmButton">Submit</a>
    </div>
@endif

{!! Form::close() !!}

@include('widgets._mustang_select', ['mustangCurrencies' => $mustangCurrencies, 'showLootTables' => false])
@if ($isClaim)
    @include('widgets._loot_select_row', ['items' => $items, 'currencies' => $currencies, 'showLootTables' => false, 'showRaffles' => true])
@else
    @include('widgets._loot_select_row', ['items' => $items, 'currencies' => $currencies, 'showLootTables' => false, 'showRaffles' => false])
@endif

@if ($isClaim)
    @section('scripts')
        @parent
        <script>
            $(function() {
                // A Geno with no edits left locks the claim: every other field is disabled until another Geno (or none) is picked
                const $select = $('#genoSelect');
                if (!$select.length) return;
                const $alert = $('#genoEditsAlert');
                function check() {
                    const $picked = $select.find(':selected');
                    const locked = $select.val() !== '' && Number($picked.data('left')) <= 0;
                    $('#submissionForm').find('input, select, textarea, button').not($select).not('[name=_token]').prop('disabled', locked);
                    $('#submissionForm').find('.btn').not($select).toggleClass('disabled', locked);
                    $alert.toggleClass('d-none', !locked);
                    if (locked) {
                        $alert.html('You have used up all of your edits for ' + $('<span>').text($picked.data('name')).html() + '. Submit a design <a href="{{ url('designs') }}">here</a>.');
                    }
                }
                $select.on('change', check);
                check();
            });
        </script>
    @endsection
@endif
