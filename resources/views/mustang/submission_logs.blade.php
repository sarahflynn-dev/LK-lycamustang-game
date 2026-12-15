@extends('mustang.layout', ['isGeno' => $mustang->is_geno])

@section('profile-title')
    {{ $mustang->fullName }}'s Mission Entries
@endsection

@section('meta-img')
    {{ $mustang->image->thumbnailUrl }}
@endsection

@section('profile-content')
    {!! breadcrumbs([
        $mustang->category->masterlist_sub_id ? $mustang->category->sublist->name . ' Masterlist' : 'Discovered Mustangs' => $mustang->category->masterlist_sub_id ? 'sublist/' . $mustang->category->sublist->key : 'masterlist',
        $mustang->fullName => $mustang->url,
        'Mission Entries' => $mustang->url . '/submissions',
    ]) !!}

    @include('mustang._header', ['mustang' => $mustang])

    <h3>Mission Entries</h3>

    @if (count($logs))
        {!! $logs->render() !!}

        <div class="mb-4 logs-table">
            <div class="logs-table-header">
                <div class="row">
                    <div class="col-12 col-md-2">
                        <div class="logs-table-cell">Submitted By</div>
                    </div>
                    <div class="col-6 col-md-2">
                        <div class="logs-table-cell">Mission</div>
                    </div>
                    <div class="col-6 col-md-4">
                        <div class="logs-table-cell">Link</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="logs-table-cell">Date</div>
                    </div>
                </div>
            </div>
            <div class="logs-table-body">
                @foreach ($logs as $log)
                    <div class="logs-table-row">
                        <div class="row flex-wrap">
                            <div class="col-12 col-md-2">
                                <div class="logs-table-cell">
                                    {!! $log->user->displayName !!}
                                </div>
                            </div>
                            <div class="col-6 col-md-2">
                                <div class="logs-table-cell">
                                    {!! $log->mission_id ? $log->mission->displayName : '---' !!}
                                </div>
                            </div>
                            <div class="col-6 col-md-4">
                                <div class="logs-table-cell">
                                    <span class="ubt-texthide"><a href="{{ $log->url }}">{{ $log->url }}</a></span>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="logs-table-cell">
                                    {!! pretty_date($log->created_at) !!}
                                </div>
                            </div>
                            <div class="col-6 col-md-1">
                                <div class="logs-table-cell">
                                    <a href="{{ $log->viewUrl }}" class="btn btn-primary btn-sm py-0 px-1">Details</a>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {!! $logs->render() !!}
    @else
        <p>No entries found.</p>
    @endif

@endsection
