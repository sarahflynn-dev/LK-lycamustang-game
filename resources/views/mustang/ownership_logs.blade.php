@extends('mustang.layout', ['isGeno' => $mustang->is_geno])

@section('profile-title')
    {{ $mustang->fullName }}'s Ownership History
@endsection

@section('meta-img')
    {{ $mustang->image->thumbnailUrl }}
@endsection

@section('profile-content')
    @if ($mustang->is_geno)
        {!! breadcrumbs(['Geno Masterlist' => 'genos', $mustang->fullName => $mustang->url, 'Ownership History' => $mustang->url . '/ownership']) !!}
    @else
        {!! breadcrumbs([
            $mustang->category->masterlist_sub_id ? $mustang->category->sublist->name . ' Masterlist' : 'Discovered Mustangs' => $mustang->category->masterlist_sub_id ? 'sublist/' . $mustang->category->sublist->key : 'masterlist',
            $mustang->fullName => $mustang->url,
            'Ownership History' => $mustang->url . '/ownership',
        ]) !!}
    @endif

    @include('mustang._header', ['mustang' => $mustang])

    <h3>Ownership History</h3>

    {!! $logs->render() !!}
    <div class="mb-4 logs-table">
        <div class="logs-table-header">
            <div class="row">
                <div class="col-6 col-md">
                    <div class="logs-table-cell">Sender</div>
                </div>
                <div class="col-6 col-md">
                    <div class="logs-table-cell">Recipient</div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="logs-table-cell">Log</div>
                </div>
                <div class="col-6 col-md">
                    <div class="logs-table-cell">Date</div>
                </div>
            </div>
        </div>
        <div class="logs-table-body">
            @foreach ($logs as $log)
                <div class="logs-table-row">
                    @include('user._ownership_log_row', ['log' => $log, 'user' => $mustang->user])
                </div>
            @endforeach
        </div>
    </div>
    {!! $logs->render() !!}
@endsection
