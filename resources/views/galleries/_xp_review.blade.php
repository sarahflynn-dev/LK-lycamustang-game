{{-- A submission's XP on its queue card, with staff controls while it's waiting. The Effort choice is sent along with
     Approve or Give XP; Save Effort keeps it for later. --}}
@php
    $isStaff = Auth::check() && Auth::user()->hasPower('manage_submissions');
    $waiting = $isStaff && $submission->xp->status == 'Pending';
    $canVote = $waiting && $submission->status == 'Pending' && $submission->collaboratorApproval;
    $canGive = $waiting && $submission->status == 'Accepted';
    $xpFormId = $canVote ? 'voteApproveForm-' . $submission->id : 'giveXpForm-' . $submission->id;
    $editUrl = 'admin/gallery/edit/' . $submission->id;
@endphp
<div class="xp-review">
    <h6>Mustang &amp; Handler XP</h6>
    @include('galleries._xp_summary', ['submission' => $submission])
    @if ($canGive)
        {!! Form::open(['url' => $editUrl . '/give-xp', 'id' => $xpFormId]) !!}
        {!! Form::close() !!}
    @endif
    @if ($canVote || $canGive)
        <div class="xp-review-controls">
            @foreach ((new \App\Services\XpManager())->fields($submission->xp->data)->where('isStaffOnly', true) as $field)
                @php $selected = $submission->xp->data['shared'][$field->id]['id'] ?? $field->default; @endphp
                <input type="hidden" name="staff_xp_was[{{ $field->id }}]" value="{{ $selected }}" form="{{ $xpFormId }}" />
                <label class="xp-choice">
                    <span>{{ $field->name }}</span>
                    <select name="staff_xp[{{ $field->id }}]" class="form-control form-control-sm" form="{{ $xpFormId }}" autocomplete="off">
                        @foreach ($field->options as $option)
                            @include('galleries._xp_option', ['selected' => $selected])
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="btn btn-outline-info btn-sm" form="{{ $xpFormId }}" formaction="{{ url($editUrl . '/xp') }}">Save {{ $field->name }}</button>
            @endforeach
            @if ($canGive)
                <button type="submit" class="btn btn-success btn-sm" form="{{ $xpFormId }}">Give XP</button>
                <button type="submit" class="btn btn-outline-danger btn-sm" form="{{ $xpFormId }}" formaction="{{ url($editUrl . '/deny-xp') }}">Deny XP</button>
            @endif
        </div>
    @endif
    @if ($waiting && $submission->status != 'Rejected')
        <div class="small mt-2">
            {{ $canVote ? 'The XP is given when the submission is accepted. ' : '' }}<a href="{{ url('gallery/edit/' . $submission->id) }}">Edit the other choices</a>
        </div>
    @endif
</div>
