<div class="card">
    <div class="card-body">
        <h4>Default Mission Rewards</h4>
        @if (isset($staffView) && $staffView)
            <p>For reference, these are the default rewards for this mission. The editable section above is <u>inclusive</u> of these rewards.</p>
            @if ($count)
                <p>This user has completed this mission <strong>{{ $count }}</strong> time{{ $count == 1 ? '' : 's' }}.</p>
            @endif
        @else
            <p>These are the default rewards for this mission. The actual rewards you receive may be edited by a staff member during the approval process.</p>
            @if ($count)
                <p>You have completed this mission <strong>{{ $count }}</strong> time{{ $count == 1 ? '' : 's' }}.</p>
            @endif
        @endif
        <table class="table table-sm mb-0">
            <thead>
                <tr>
                    <th width="70%">Reward</th>
                    <th width="30%">Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($mission->rewards as $reward)
                    <tr>
                        <td>{!! $reward->reward->displayName !!}</td>
                        <td>{{ $reward->quantity }}</td>
                    </tr>
                @endforeach
                @if ($mission->characterCategory)
                    <tr>
                        <td>Place in {!! $mission->characterCategory->displayName !!}</td>
                        <td>{{ $mission->character_category_limit == 1 ? '1 Character' : 'Up to ' . $mission->character_category_limit . ' Characters' }}</td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
</div>
