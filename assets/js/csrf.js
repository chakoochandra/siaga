/*
 * Keeps CSRF tokens current. CodeIgniter's token IS the value of its CSRF cookie, and a form carries the copy printed
 * when the page was built. When the cookie is replaced meanwhile (a request that arrived without it, another app on
 * the same host with the same cookie name, a second tab), that copy no longer matches and the POST is refused with
 * "The action you have requested is not allowed". So every POST form gets the cookie's current value just before it is
 * sent, and so does every jQuery POST that carries a token (load this after jQuery). The server check is unchanged (double-submit cookie).
 * Names come from the script tag: data-token-name (form field) and data-cookie-name (cookie).
 */
(function (w, d) {
    var me = d.currentScript;
    var field = (me && me.getAttribute('data-token-name')) || 'csrf_token';
    var cookie = (me && me.getAttribute('data-cookie-name')) || 'csrf_cookie';

    w.csrfCookieToken = function () {
        var m = d.cookie.match(new RegExp('(?:^|;\\s*)' + cookie.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '=([0-9a-f]{32})(?:;|$)'));
        return m ? m[1] : null;
    };

    // capture phase: runs before the page's own submit handlers (validation, AJAX submit, loading buttons)
    d.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form || !form.elements || String(form.method).toLowerCase() !== 'post') return;
        var input = form.elements[field];
        var token = w.csrfCookieToken();
        if (input && token && input.value !== token) {
            if (input.length && !input.tagName) { // several fields with that name
                for (var i = 0; i < input.length; i++) input[i].value = token;
            } else {
                input.value = token;
            }
        }
    }, true);

    // jQuery POSTs (tables, modals, settings): data is already a query string or a FormData here
    if (w.jQuery) {
        w.jQuery.ajaxPrefilter(function (options) {
            if (options.crossDomain || String(options.type).toUpperCase() !== 'POST') return;
            var token = w.csrfCookieToken();
            if (!token) return;
            if (typeof options.data === 'string') {
                options.data = options.data.replace(new RegExp('(^|&)' + field + '=[^&]*', 'g'), '$1' + field + '=' + token);
            } else if (w.FormData && options.data instanceof w.FormData && options.data.has && options.data.has(field)) {
                options.data.set(field, token);
            }
        });
    }
})(window, document);
