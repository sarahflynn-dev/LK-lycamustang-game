<h1>
    {{ $request->typeName }} (#{{ $request->id }}): {!! $request->mustang ? $request->mustang->displayName : 'Deleted Mustang [#' . $request->mustang_id . ']' !!}
    <span class="float-right badge badge-{{ $request->status == 'Draft' || $request->status == 'Pending' ? 'secondary' : ($request->status == 'Approved' ? 'success' : 'danger') }}">{{ $request->status }}</span>
</h1>

@if (isset($request->staff_id))
    @if ($request->staff_comments && ($request->user_id == Auth::user()->id || Auth::user()->hasPower('manage_mustangs')))
        <h5 class="text-danger">Staff Comments ({!! $request->staff->displayName !!})</h5>
        <div class="card border-danger mb-3">
            <div class="card-body">{!! nl2br(htmlentities($request->staff_comments)) !!}</div>
        </div>
    @else
        <p>No staff comment was provided.</p>
    @endif
@endif

{{-- Jump links to each section of the page --}}
@php
    $sections = ['image' => [$request->isRegistration ? 'Artwork' : 'Masterlist Image', $request->has_image && !$request->missing]];
    if (!$request->isRegistration) {
        $sections['traits'] = ['Traits', $request->has_features];
    }
    $sections += ['addons' => ['Add-ons', $request->has_addons], 'comments' => ['Comments', $request->has_comments]];
@endphp
<ul class="nav nav-tabs mb-3">
    @foreach ($sections as $key => [$name, $done])
        <li class="nav-item">
            <a class="nav-link" href="#section-{{ $key }}"><i class="text-{{ $done ? 'success fas fa-check' : 'danger fas fa-times' }} fa-fw mr-2"></i>{{ $name }}</a>
        </li>
    @endforeach
    <li class="nav-item">
        <a class="nav-link" href="#section-actions"><i class="fas fa-paper-plane fa-fw mr-2"></i>{{ $request->status == 'Draft' ? 'Submit' : 'Status' }}</a>
    </li>
</ul>
