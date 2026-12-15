<div class="card h-100">
    <div class="m-1">
        <div class="row">
            <div class="col-md-6 text-center align-self-center">
                <a href="{{ $mustang->mustang->url }}"><img src="{{ $loop->count == 1 ? $mustang->image->imageUrl : $mustang->image->thumbnailUrl }}" class="mw-100 img-thumbnail" alt="{{ $mustang->fullName }}" /></a>
            </div>
            <div class="col-md text-center">
                <div class="mt-2">
                    <h5>
                        {{ $mustang->displayType }}: <a href="{{ $mustang->mustang->url }}">{!! $mustang->mustang->slug !!}</a> ・ <span
                            class="{{ $mustang->is_open && $mustang->sales->is_open ? 'text-success' : '' }}">[{{ $mustang->is_open && $mustang->sales->is_open ? 'Open' : 'Closed' }}]</span><br />
                        <small>
                            {!! $mustang->image->species->displayName !!}@if ($mustang->image->rarity_id) ・ {!! $mustang->image->rarity->displayName !!}@endif<br />
                        </small>
                    </h5>

                    @if ($loop->count == 1)
                        <div class="mb-2">
                            @if (config('lorekeeper.extensions.traits_by_category'))
                                <div>
                                    @php
                                        $traitgroup = $mustang->image
                                            ->features()
                                            ->get()
                                            ->groupBy('feature_category_id');
                                    @endphp
                                    @if ($mustang->image->features()->count())
                                        @foreach ($traitgroup as $key => $group)
                                            <div>
                                                @if ($group->count() > 1)
                                                    <div>
                                                        <strong>{!! $key ? $group->first()->feature->category->displayName : 'Miscellaneous' !!}:</strong>
                                                        @foreach ($group as $feature)
                                                            {!! $feature->feature->displayName !!}@if ($feature->data)
                                                                ({{ $feature->data }})
                                                            @endif{{ !$loop->last ? ', ' : '' }}
                                                        @endforeach
                                                    </div>
                                                @else
                                                    <strong>{!! $key ? $group->first()->feature->category->displayName : 'Miscellaneous' !!}:</strong>
                                                    {!! $group->first()->feature->displayName !!}
                                                    @if ($group->first()->data)
                                                        ({{ $group->first()->data }})
                                                    @endif
                                                @endif
                                            </div>
                                        @endforeach
                                    @else
                                        <div>No traits listed.</div>
                                    @endif
                                </div>
                            @else
                                <div>
                                    <?php $features = $mustang->image
                                        ->features()
                                        ->with('feature.category')
                                        ->get(); ?>
                                    @if ($features->count())
                                        @foreach ($features as $feature)
                                            <div>
                                                @if ($feature->feature->feature_category_id)
                                                    <strong>{!! $feature->feature->category->displayName !!}:</strong>
                                                    @endif {!! $feature->feature->displayName !!} @if ($feature->data)
                                                        ({{ $feature->data }})
                                                    @endif
                                            </div>
                                        @endforeach
                                    @else
                                        <div>No traits listed.</div>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endif

                    <h6>
                        <div class="mb-2">
                            Design:
                            @foreach ($mustang->image->designers as $designer)
                                {!! $designer->displayLink() !!}{{ !$loop->last ? ', ' : '' }}
                            @endforeach ・
                            Art:
                            @foreach ($mustang->image->artists as $artist)
                                {!! $artist->displayLink() !!}{{ !$loop->last ? ', ' : '' }}
                            @endforeach
                        </div>

                        {!! $mustang->price !!}
                        {!! isset($mustang->link) || isset($mustang->data['end_point']) ? '<br/>' : '' !!}
                        @if (isset($mustang->data['end_point']))
                            {{ $mustang->data['end_point'] }}
                        @endif
                        {{ isset($mustang->link) && (!isset($mustang->sales->comments_open_at) || (Auth::check() && Auth::user()->hasPower('edit_pages')) || $mustang->sales->comments_open_at < Carbon\Carbon::now()) && isset($mustang->data['end_point']) ? ' ・ ' : '' }}
                        @if (isset($mustang->link) && (!isset($mustang->sales->comments_open_at) || (Auth::check() && Auth::user()->hasPower('edit_pages')) || $mustang->sales->comments_open_at < Carbon\Carbon::now()))
                            <a href="{{ $mustang->link }}">{{ $mustang->typeLink }}</a>
                        @endif
                    </h6>

                    <p>{!! $mustang->description !!}</p>
                </div>
            </div>
        </div>
    </div>
</div>
