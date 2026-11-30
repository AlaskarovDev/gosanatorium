{{-- «Приведи друга»: analytics helper (GA4 gtag + Yandex Metrica) and the ref_link_visit event after a ?ref= redirect --}}
<script>
(function () {
    window.gsRefTrack = function (name, params) {
        params = params || {};
        try { if (typeof window.gtag === 'function') { window.gtag('event', name, params); } } catch (e) {}
        try { if (typeof window.ym === 'function') { window.ym(109569026, 'reachGoal', name, params); } } catch (e) {}
    };
    var m = document.cookie.match(/(?:^|;\s*)gs_ref_visit=([A-Za-z0-9]+)/);
    if (m) {
        document.cookie = 'gs_ref_visit=; Max-Age=0; path=/';
        var code = m[1];
        var send = function () { window.gsRefTrack('ref_link_visit', { code: code }); };
        if (document.readyState === 'complete') { setTimeout(send, 800); } else { window.addEventListener('load', function () { setTimeout(send, 800); }); }
    }
})();
</script>
