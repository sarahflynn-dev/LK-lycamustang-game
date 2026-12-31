@extends('home.layout')

@section('home-title')
    {{ $patrol->name }}
@endsection

@section('home-content')
    {!! breadcrumbs(['Trail Patrols' => 'patrols', $patrol->name => 'patrols/' . $patrol->id]) !!}
    <h1>{{ $patrol->name }}</h1>
    @if ($patrol->description)
        <p>{!! nl2br(e($patrol->description)) !!}</p>
    @endif
    @include('patrols._facts')
    @if ($patrol->statName)
        <p class="small text-muted">Your best horse's {{ $patrol->statName }} counts. At {{ $patrol->difficulty }} there's a 50% chance it goes well, and each point above or below changes that by 1%, from 5% up to 95%.</p>
    @endif

    @if ($isFull)
        <div class="alert alert-info">You have as many patrols out as you can. <a href="{{ url('patrols') }}">Finish one</a> to send another.</div>
    @elseif ($horses->isEmpty() && $groupHorses->isEmpty())
        <div class="alert alert-secondary">There aren't any horses to send yet.</div>
    @else
        {!! Form::open(['url' => 'patrols/' . $patrol->id]) !!}
        <h2>Pick Your Group</h2>
        <p>Everyone after the first horse adds {{ $groupBonus }}% more items and money.</p>
        <div class="row">
            @foreach (['First Horse', 'Second Horse (Optional)'] as $index => $label)
                <div class="col-md-6 form-group">
                    <label for="horse{{ $index }}">{{ $label }}</label>
                    <select name="mustang_ids[]" id="horse{{ $index }}" class="form-control" {{ $index ? '' : 'required' }}>
                        <option value="">{{ $index ? 'None' : 'Pick a horse' }}</option>
                        @if ($horses->count())
                            <optgroup label="Your Mustangs">
                                @foreach ($horses as $horse)
                                    <option value="{{ $horse->id }}" {{ $horse->is_busy || $horse->energy_now < $patrol->energy ? 'disabled' : '' }} {{ old('mustang_ids.' . $index) == $horse->id ? 'selected' : '' }}>
                                        {{ $horse->fullName }} ({{ $horse->is_busy ? 'on patrol' : ($patrol->statName ? $patrol->statName . ' ' . ($horse->horseState->{$patrol->stat} ?? 0) . ', ' : '') . $horse->energy_now . ' energy' }})</option>
                                @endforeach
                            </optgroup>
                        @endif
                        @if ($groupHorses->count())
                            <optgroup label="Group Horses">
                                @foreach ($groupHorses as $horse)
                                    <option value="{{ $horse->id }}" {{ $horse->is_busy ? 'disabled' : '' }} {{ old('mustang_ids.' . $index) == $horse->id ? 'selected' : '' }}>{{ $horse->fullName }}{{ $horse->is_busy ? ' (on your other patrol)' : '' }}</option>
                                @endforeach
                            </optgroup>
                        @endif
                    </select>
                </div>
            @endforeach
        </div>

        @if ($handlers->count())
            <div class="row">
                @foreach (range(0, \App\Services\PatrolManager::MAX_HANDLERS - 1) as $index)
                    @if ($index < $handlers->count())
                        <div class="col-md-4 form-group">
                            <label for="handler{{ $index }}">Handler {{ $index + 1 }} (Optional)</label>
                            <select name="character_ids[]" id="handler{{ $index }}" class="form-control">
                                <option value="">None</option>
                                @foreach ($handlers as $handler)
                                    <option value="{{ $handler->id }}" {{ $handler->is_busy ? 'disabled' : '' }} {{ old('character_ids.' . $index) == $handler->id ? 'selected' : '' }}>{{ $handler->name ?: 'Unnamed' }}{{ $handler->is_busy ? ' (on patrol)' : '' }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                @endforeach
            </div>
        @else
            <p class="small text-muted">You don't have any Handlers yet. You can <a href="{{ url('characters/create') }}">create one</a> to bring back more.</p>
        @endif

        @if ($items->count())
            <div class="form-group">
                {!! Form::label('item_id', 'Item (Optional)') !!}
                <select name="item_id" id="item_id" class="form-control">
                    <option value="">None</option>
                    @foreach ($items as $item)
                        <option value="{{ $item->id }}" {{ old('item_id') == $item->id ? 'selected' : '' }}>{{ $item->name }} ({{ ['stat' => '+' . $item->amount . ' to every stat', 'rewards' => $item->amount . '% more rewards', 'time' => $item->amount . '% shorter trip'][$item->effect] }}, {{ $item->quantity }} left)</option>
                    @endforeach
                </select>
                <div class="small text-muted mt-1">It's used up when they leave.</div>
            </div>
        @endif

        <div class="text-right">{!! Form::submit('Send Patrol', ['class' => 'btn btn-primary']) !!}</div>
        {!! Form::close() !!}
    @endif
@endsection
