{!! Form::open(['url' => $geno->url . '/reroll']) !!}
@if ($isFoal)
    <p>Use an item to re-roll your breeding result. Any abnormalities this Geno has will be lost.</p>
    @if ($canBeLethal)
        <p class="text-danger">These parents can have a foal with Lethal White Syndrome (LWS). If that happens, this Geno will be removed.</p>
    @endif
@else
    <p>Use an item to randomize your geno option.</p>
@endif
<div class="form-group">
    {!! Form::label('reroll_item', 'Item') !!}
    <select name="item_id" id="reroll_item" class="form-control" required @disabled($items->isEmpty())>
        <option value="">{{ $items->isEmpty() ? 'You don\'t have any re-roll items' : 'Pick an item' }}</option>
        @foreach ($items as $item)
            <option value="{{ $item->id }}">{{ $item->name }} ({{ $item->owned }} left)</option>
        @endforeach
    </select>
    <small class="form-text text-muted">Uses up the item and one edit. The coat, sex, build, temperament, abnormalities and traits are all replaced, and it can't be undone.</small>
</div>
<div class="text-right">
    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
    <button type="submit" class="btn btn-primary" @disabled($items->isEmpty())>Submit</button>
</div>
{!! Form::close() !!}
