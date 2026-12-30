@extends('admin.layout')

@section('admin-title')
    Downloads
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'Downloads' => 'admin/downloads']) !!}

    <h1>Downloads</h1>

    <p>These are the bases on the <a href="{{ url('info/downloads') }}">Downloads page</a>. Each has a preview picture that everyone can see, and files that members can download once they're logged in. Drafts are only shown to staff.</p>
    <p>Drag to sort. Bases with the same section are shown together, and sections follow the order of their first base. The text at the top of the page is edited under <a href="{{ url('admin/pages') }}">Pages</a>.</p>

    <div class="text-right mb-3"><a class="btn btn-primary" href="{{ url('admin/downloads/create') }}"><i class="fas fa-plus"></i> Add New Base</a></div>

    @if (!count($downloads))
        <p>No bases found.</p>
    @else
        <table class="table table-sm download-table">
            <tbody id="sortable" class="sortable">
                @foreach ($downloads as $download)
                    <tr class="sort-item" data-id="{{ $download->id }}">
                        <td>
                            <div class="d-flex align-items-center">
                                <a class="fas fa-arrows-alt-v handle mr-3" href="#" aria-label="Drag to sort"></a>
                                <div class="download-thumb mr-3">
                                    @if ($download->previewUrl)
                                        <img src="{{ $download->previewUrl }}" alt="" />
                                    @else
                                        <i class="fas fa-image" aria-hidden="true"></i>
                                    @endif
                                </div>
                                <div>
                                    <a href="{{ $download->adminUrl }}">{{ $download->name }}</a>
                                    @if (!$download->is_visible)
                                        <span class="badge badge-warning ml-1">Draft</span>
                                    @endif
                                    <div class="text-muted small">
                                        {{ $download->section ?? 'No section' }} &middot;
                                        {{ $download->files->count() }} {{ Str::plural('file', $download->files->count()) }} &middot;
                                        {{ $download->files->sum('download_count') }} {{ Str::plural('download', $download->files->sum('download_count')) }}
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="text-right align-middle"><a href="{{ $download->adminUrl }}" class="btn btn-primary">Edit</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @include('admin.creators._sort_form', ['url' => 'admin/downloads/sort', 'label' => 'Save Order'])
    @endif
@endsection

@section('scripts')
    @parent
    @include('admin.creators._sort_js')
@endsection
