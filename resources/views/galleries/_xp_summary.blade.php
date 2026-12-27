{{-- What each character earns from a piece --}}
@php $xpStatuses = ['Pending' => ['warning', 'Waiting for staff'], 'Awarded' => ['success', 'Given'], 'Denied' => ['danger', 'Denied']]; @endphp
<div class="xp-summary mb-3">
    @foreach ($submission->xp->rows as $row)
        <div class="xp-summary-row">
            <div>
                @if ($row['model'])
                    <a href="{{ $row['model']->url }}">{{ $row['type'] == 'mustang' ? $row['model']->fullName : $row['model']->name }}</a>
                @else
                    <span class="text-muted">Deleted {{ $row['type'] }}</span>
                @endif
                <div class="small text-muted">
                    {{ collect($row['choices'])->map(fn($choice) => $choice['name'] . ' ' . $choice['xp'])->join(' + ') }}{{ $row['shared'] ? ' + Whole piece ' . $row['shared'] : '' }}@foreach ($row['addons'] as $addon)
                        + {{ $addon['name'] }} {{ $addon['xp'] }}
                    @endforeach
                </div>
            </div>
            <strong class="text-nowrap">{{ $row['total'] }} XP</strong>
        </div>
    @endforeach
    @php $sharedChoices = collect($submission->xp->data['shared'])->filter(fn($choice) => $choice['xp']); @endphp
    @if ($sharedChoices->count())
        <div class="small text-muted">Whole piece: {{ $sharedChoices->map(fn($choice) => $choice['name'] . ' ' . $choice['xp'])->join(' + ') }}</div>
    @endif
    <div class="mt-1">
        <strong>Total: {{ $submission->xp->total }} XP</strong>
        <span class="badge badge-{{ $xpStatuses[$submission->xp->status][0] }} ml-1">{{ $xpStatuses[$submission->xp->status][1] }}</span>
    </div>
</div>
