{{-- The XP one character got from a piece, or will get if staff approve it --}}
@php $earned = $submission->xp && $submission->xp->status != 'Denied' ? $submission->xp->xpFor($type, $id) : null; @endphp
@if ($earned)
    <div class="small text-muted">+{{ $earned }} XP{{ $submission->xp->status == 'Pending' ? ' pending' : '' }}</div>
@endif
