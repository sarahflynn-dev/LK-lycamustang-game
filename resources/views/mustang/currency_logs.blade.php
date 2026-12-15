@extends('mustang.layout', ['isGeno' => $mustang->is_geno])

@section('profile-title')
    {{ $mustang->fullName }}'s Currency Logs
@endsection

@section('meta-img')
    {{ $mustang->image->thumbnailUrl }}
@endsection

@section('profile-content')
    {!! breadcrumbs([
        $mustang->category->masterlist_sub_id ? $mustang->category->sublist->name . ' Masterlist' : 'Discovered Mustangs' => $mustang->category->masterlist_sub_id ? 'sublist/' . $mustang->category->sublist->key : 'masterlist',
        $mustang->fullName => $mustang->url,
        'Bank' => $mustang->url . '/bank',
        'Logs' => $mustang->url . '/currency-logs',
    ]) !!}

    @include('mustang._header', ['mustang' => $mustang])

    <h3>Currency Logs</h3>

    {!! $logs->render() !!}

    <div class="mb-4 logs-table">
        <div class="logs-table-header">
            <div class="row">
                <div class="col-6 col-md-2">
                    <div class="logs-table-cell">Sender</div>
                </div>
                <div class="col-6 col-md-2">
                    <div class="logs-table-cell">Recipient</div>
                </div>
                <div class="col-6 col-md-2">
                    <div class="logs-table-cell">Currency</div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="logs-table-cell">Log</div>
                </div>
                <div class="col-6 col-md-2">
                    <div class="logs-table-cell">Date</div>
                </div>
            </div>
        </div>
        <div class="logs-table-body">
            @foreach ($logs as $log)
                <div class="logs-table-row">
                    @include('user._currency_log_row', ['log' => $log, 'owner' => $mustang])
                </div>
            @endforeach
        </div>
    </div>
    {!! $logs->render() !!}
@endsection
