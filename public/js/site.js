function loadModal(url, title) {
    $('#modal').find('.modal-body').html('');
    $('#modal').find('.modal-title').html(title);
    $('#modal').find('.modal-body').load(url, function( response, status, xhr ) {
        if ( status == "error" ) {
            var msg = "Error: ";
            $( "#modal" ).find('.modal-body').html( msg + xhr.status + " " + xhr.statusText );
        }
        else {
            $('#modal [data-toggle=tooltip]').tooltip({html: true});
            $('#modal [data-toggle=toggle]').bootstrapToggle();
            $('#modal .cp').colorpicker();
        }
    });
    $('#modal').modal('show');
}
// The nav bar's clock: New York time, refreshed every minute
$(function() {
    var $clock = $('.nav-clock');
    if (!$clock.length || !window.Intl) return;
    var format = new Intl.DateTimeFormat('en-US', { timeZone: 'America/New_York', month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit', timeZoneName: 'short' });
    function tick() {
        var now = new Date();
        var parts = {};
        format.formatToParts(now).forEach(function(p) { parts[p.type] = p.value; });
        $clock.text(parts.month + ' ' + parts.day + ', ' + parts.hour + ':' + parts.minute + ' ' + parts.dayPeriod + ' ' + parts.timeZoneName).attr('datetime', now.toISOString());
        setTimeout(tick, 60000 - (now.getTime() % 60000));
    }
    tick();
});

// The Home banner's date line: New York time at the LCRF Research Center, refreshed every minute
$(function() {
    var $line = $('.lcrf-clock');
    if (!$line.length || !window.Intl) return;
    var format = new Intl.DateTimeFormat('en-US', { timeZone: 'America/New_York', weekday: 'long', month: 'long', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit', timeZoneName: 'short' });
    function tick() {
        var now = new Date();
        var p = {};
        format.formatToParts(now).forEach(function(part) { p[part.type] = part.value; });
        $line.text('It is ' + p.weekday + ', ' + p.month + ' ' + p.day + ', ' + p.year + ' at the LCRF Research Center. The time is ' + p.hour + ':' + p.minute + ' ' + p.dayPeriod + ' ' + p.timeZoneName + '.');
        setTimeout(tick, 60000 - (now.getTime() % 60000));
    }
    tick();
});
