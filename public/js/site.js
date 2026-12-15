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
