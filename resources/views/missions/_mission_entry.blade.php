<div class="row world-entry">
    @if ($mission->has_image)
        <div class="col-md-3 world-entry-image"><a href="{{ $mission->imageUrl }}" data-lightbox="entry" data-title="{{ $mission->name }}"><img src="{{ $mission->imageUrl }}" class="world-entry-image" alt="{{ $mission->name }}" /></a></div>
    @endif
    <div class="{{ $mission->has_image ? 'col-md-9' : 'col-12' }}">
        <x-admin-edit title="Mission" :object="$mission" />
        <div class="mb-3">
            @if (isset($isPage))
                <h1 class="mb-0">{!! $mission->name !!} <a href="{{ $mission->idUrl }}" class="world-entry-search text-muted"><i class="fas fa-search"></i></a></h1>
            @else
                <h2 class="mb-0"><a href="{{ $mission->idUrl }}">{!! $mission->name !!}</a></h2>
            @endif
            @if ($mission->mission_category_id)
                <div><strong>Category: </strong>{!! $mission->category->displayName !!}</div>
            @endif
            @if ($mission->facility_only)
                <div><strong>Open to: </strong>Users with a Facility</div>
            @endif
            @if ($mission->start_at && $mission->start_at->isFuture())
                <div><strong>Starts: </strong>{!! format_date($mission->start_at) !!} ({{ $mission->start_at->diffForHumans() }})</div>
            @endif
            @if ($mission->end_at)
                <div><strong>Ends: </strong>{!! format_date($mission->end_at) !!} ({{ $mission->end_at->diffForHumans() }})</div>
            @endif
        </div>
        <div class="world-entry-text">
            <p>{{ $mission->summary }}</p>
            <h3 class="mb-3"><a data-toggle="collapse" href="#mission-{{ $mission->id }}" @if (isset($isPage)) aria-expanded="true" @endif)>Details <i class="fas fa-angle-down"></i></a></h3>
            <div class="collapse @if (isset($isPage)) show @endif mb-5" id="mission-{{ $mission->id }}">
                @if ($mission->parsed_description)
                    {!! $mission->parsed_description !!}
                @else
                    <p>No further details.</p>
                @endif
                @if ($mission->hide_submissions == 1 && isset($mission->end_at) && $mission->end_at > Carbon\Carbon::now())
                    <p class="text-info">Entries to this mission are hidden until this mission ends.</p>
                @elseif($mission->hide_submissions == 2)
                    <p class="text-info">Entries to this mission are hidden.</p>
                @endif
            </div>
            @if ($mission->prerequisites->count())
                <h3>Requirements</h3>
                @include('widgets._prerequisites', ['object' => $mission])
            @endif
            <h3>Rewards</h3>
            @if (!count($mission->rewards) && !$mission->characterCategory)
                No rewards.
            @else
                <table class="table table-sm">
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
            @endif
        </div>
        <div class="text-right">
            @if ($mission->end_at && $mission->end_at->isPast())
                <span class="text-secondary">This mission has ended.</span>
            @elseif($mission->start_at && $mission->start_at->isFuture())
                <span class="text-secondary">This mission is not open for entries yet.</span>
            @elseif($mission->facility_only && Auth::user()?->isWildHerd)
                <span class="text-secondary">You need a Facility to enter this mission.</span>
            @elseif(Auth::check() && !$mission->meetsPrerequisites(Auth::user()))
                <span class="text-secondary">You don't meet the requirements yet.</span>
            @else
                <a href="{{ url('submissions/new?mission_id=' . $mission->id) }}" class="btn btn-primary">Submit Mission</a>
            @endunless
    </div>
</div>
</div>
