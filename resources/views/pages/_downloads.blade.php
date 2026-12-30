{{-- The bases on the Downloads page, by section. Staff add them from Admin > Downloads. --}}
@php
    $canEdit = Auth::check() && Auth::user()->hasPower('edit_pages');
@endphp
<div class="downloads">
    @if ($canEdit)
        <div class="text-right mb-2"><a class="btn btn-primary btn-sm" href="{{ url('admin/downloads') }}"><i class="fas fa-cog mr-1"></i>Manage Downloads</a></div>
    @endif

    @if (!$downloads->where('is_visible', 1)->count())
        <p>Bases are coming soon! Please check back later.</p>
    @endif

    @foreach ($downloads->groupBy(fn($download) => $download->section ?? '') as $section => $group)
        @if ($section !== '')
            <h2>{{ $section }}</h2>
        @endif
        <div class="download-grid">
            @foreach ($group as $download)
                <div class="card download-card {{ $download->is_visible ? '' : 'download-draft' }}">
                    <div class="card-header">
                        <span>{{ $download->name }}</span>
                        @if (!$download->is_visible)
                            <span class="badge badge-warning">Draft</span>
                        @endif
                        @if ($canEdit)
                            <a href="{{ $download->adminUrl }}" class="download-edit" aria-label="Edit {{ $download->name }}"><i class="fas fa-pen" aria-hidden="true"></i></a>
                        @endif
                    </div>
                    <div class="download-preview">
                        @if ($download->previewUrl)
                            <a href="{{ $download->previewUrl }}" data-lightbox="downloads" data-title="{{ $download->name }}"><img src="{{ $download->previewUrl }}" alt="Preview of {{ $download->name }}" loading="lazy" /></a>
                        @else
                            <span class="text-muted small">No preview yet</span>
                        @endif
                    </div>
                    @if ($download->description || $download->artist)
                        <div class="download-details">
                            @if ($download->description)
                                <div>{!! nl2br(e($download->description)) !!}</div>
                            @endif
                            @if ($download->artist)
                                <div class="text-muted small">Art by {{ $download->artist }}</div>
                            @endif
                        </div>
                    @endif
                    <div class="card-footer">
                        @if (!$download->files->count())
                            <span class="text-muted small">No files yet</span>
                        @elseif (Auth::check())
                            @foreach ($download->files as $file)
                                <a class="btn btn-primary btn-sm" href="{{ $file->url }}" title="{{ $file->name }}">
                                    <i class="hgi hgi-stroke hgi-rounded hgi-download-04" aria-hidden="true"></i>
                                    <span>{{ $file->label ? $file->label . ' (' . $file->details . ')' : $file->details }}</span>
                                </a>
                            @endforeach
                        @else
                            <a class="btn btn-primary btn-sm" href="{{ url('login') }}"><i class="fas fa-sign-in-alt" aria-hidden="true"></i><span>Log in to download</span></a>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endforeach
</div>
