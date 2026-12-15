<div class="row flex-wrap">
    <div class="col-12 col-md-2">
        <div class="logs-table-cell">{!! $log->item ? $log->item->displayName : '(Deleted Item)' !!}</div>
    </div>
    <div class="col-12 col-md-2">
        <div class="logs-table-cell">{!! $log->quantity !!}</div>
    </div>
    <div class="col-12 col-md-2">
        <div class="logs-table-cell">{!! $log->shop ? $log->shop->displayName : '(Deleted Store)' !!}</div>
    </div>
    <div class="col-12 col-md-2">
        <div class="logs-table-cell">{!! $log->mustang_id ? $log->mustang->displayName : '' !!}</div>
    </div>
    <div class="col-12 col-md-2">
        <div class="logs-table-cell">{!! $log->currency ? $log->currency->display($log->cost) : $log->cost . ' (Deleted Currency)' !!}</div>
    </div>
    <div class="col-12 col-md-2">
        <div class="logs-table-cell">{!! pretty_date($log->created_at) !!}</div>
    </div>
</div>
