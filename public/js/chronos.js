/**
 * Chronos - client-side filter for the event timeline (external file, CSP-safe).
 * Filters .chronos-event rows by free text and updates the count badge.
 */
(function () {
    var input = document.getElementById('chronos-filter');
    if (!input) { return; }

    var events = Array.prototype.slice.call(document.querySelectorAll('.chronos-event'));
    var count  = document.getElementById('chronos-count');
    var total  = events.length;

    function apply() {
        var q = input.value.toLowerCase().trim();
        var shown = 0;
        events.forEach(function (ev) {
            var match = q === '' || ev.textContent.toLowerCase().indexOf(q) !== -1;
            ev.style.display = match ? '' : 'none';
            if (match) { shown++; }
        });
        if (count) {
            count.textContent = (q === '' ? total : (shown + ' / ' + total)) + ' ' + (count.getAttribute('data-label') || 'zdarzeń');
        }
    }

    input.addEventListener('input', apply);
})();
