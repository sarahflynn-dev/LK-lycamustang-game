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

/*
 | Color squares: <span class="hex">#b2501f</span> shows a small square of the color before its code.
 | Add 'hex-only' to show the square by itself. The styling is in lycawilds.css.
 */
function showHexColors() {
    document.querySelectorAll('.hex:not(.hex-ready)').forEach(function(element) {
        var code = element.textContent.trim().replace(/^#?/, '#');
        // 3, 4, 6 or 8 digits. Anything else stays as plain text
        if (!/^#([0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/i.test(code)) return;
        element.style.setProperty('--hex', code);
        element.classList.add('hex-ready');
        if (element.classList.contains('hex-only')) element.title = code;
    });
}
$(document).ready(showHexColors);
// The re-roll button on a Geno
$(document).on('click', '.geno-reroll', function() {
    $(this).tooltip('hide');
    loadModal($(this).data('url'), $(this).data('heading'));
});
// Boxes and lists that load later
$(document).ajaxComplete(function() { setTimeout(showHexColors); });
