{{-- Crafting System extension: what a recipe needs and gives. Pass $recipe; $free (item id => free count) to show what the viewer has. --}}
<div class="row recipe-details">
    <div class="col-md-6 mb-2">
        <h6 class="recipe-heading">Ingredients</h6>
        <ul class="recipe-list">
            @foreach ($recipe->ingredients as $ingredient)
                <li>
                    {!! $ingredient->display !!}
                    @if (isset($free) && $ingredient->is_item)
                        @php $have = array_sum(array_intersect_key($free, array_flip($ingredient->eligibleItemIds))); @endphp
                        <span class="badge {{ $have >= $ingredient->quantity ? 'badge-success' : 'badge-secondary' }}" data-toggle="tooltip" title="Free in your inventory">{{ $have }}/{{ $ingredient->quantity }}</span>
                    @endif
                </li>
            @endforeach
        </ul>
        @if ($recipe->is_limited && count($recipe->limits))
            <h6 class="recipe-heading">Requirements</h6>
            <ul class="recipe-list">
                @foreach ($recipe->limits as $limit)
                    <li>{!! $limit->display !!}</li>
                @endforeach
            </ul>
            <p class="small text-muted">Requirements aren't used up.</p>
        @endif
    </div>
    <div class="col-md-6 mb-2">
        <h6 class="recipe-heading">Makes</h6>
        <ul class="recipe-list">
            @foreach ($recipe->rewardItems as $type => $assets)
                @foreach ($assets as $asset)
                    @if ($asset['asset'])
                        <li>{!! $asset['asset']->displayName !!} × {{ $asset['quantity'] }}@if ($type == 'loot_tables')
                                <span class="text-muted small">(random roll)</span>
                            @endif
                        </li>
                    @endif
                @endforeach
            @endforeach
        </ul>
    </div>
</div>
