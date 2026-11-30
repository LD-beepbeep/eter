/* Éter Radio blocks: keeps Now playing, Up next, Most played and Song request up to date from the site's REST endpoints.
   The markup built here is the same as includes/class-render.php writes; keep the two in step. */
(function () {
    'use strict';
    var cfg = window.eterRadio;
    if (!cfg) return;
    var T = cfg.t;
    var state = cfg.state;
    var skew = state && state.server_time ? state.server_time - Date.now() : 0;   // the site's clock minus ours

    function url(path, query) {
        // Works with and without pretty permalinks (rest_url can be …/wp-json/eter/v1/ or …?rest_route=/eter/v1/).
        var u = cfg.rest + path;
        if (query) u += (u.indexOf('?') < 0 ? '?' : '&') + query;
        return u;
    }
    function el(tag, cls, text) {
        var e = document.createElement(tag);
        if (cls) e.className = cls;
        if (text !== undefined) e.textContent = text;
        return e;
    }
    // <span class="eter-track"> artist – title [request badge]
    function track(t) {
        var wrap = el('span', 'eter-track');
        var artist = (t.artist || '').trim(), title = (t.title || '').trim();
        wrap.appendChild(el('span', 'eter-artist', artist));
        if (artist && title) wrap.appendChild(el('span', 'eter-sep', ' – '));
        wrap.appendChild(el('span', 'eter-title', title));
        if (t.request) wrap.appendChild(el('span', 'eter-badge', T.requestBadge));
        return wrap;
    }
    // Top 3: eter-rank-top, 4th-10th: eter-rank-high, and every place has eter-rank-N.
    function position(n) {
        var c = 'eter-position eter-rank-' + n + (n <= 3 ? ' eter-rank-top' : (n <= 10 ? ' eter-rank-high' : ''));
        return el('span', c, String(n));
    }
    function hhmm(ms) {
        var d = new Date(ms - skew);
        return ('0' + d.getHours()).slice(-2) + ':' + ('0' + d.getMinutes()).slice(-2);
    }
    function blocks(kind) {
        return document.querySelectorAll('.eter-block[data-eter="' + kind + '"]');
    }
    function emptyItem(text) {
        return el('li', 'eter-item eter-empty eter-muted', text);
    }

    function renderNow() {
        blocks('now').forEach(function (b) {
            var body = b.querySelector('.eter-body');
            body.textContent = '';
            if (state.now) body.appendChild(track(state.now));
            else body.appendChild(el('span', 'eter-muted', state.online ? T.nothing : T.offline));
        });
        progress();
    }
    function progress() {
        blocks('now').forEach(function (b) {
            var wrap = b.querySelector('.eter-progress');
            var bar = b.querySelector('.eter-progress-bar');
            if (!wrap || !bar) return;
            var n = state.now, p = 0;
            if (n && n.duration > 0 && n.start > 0) p = Math.max(0, Math.min(1, (Date.now() + skew - n.start) / n.duration));
            bar.style.width = (p * 100).toFixed(2) + '%';
            wrap.hidden = !n || !n.duration;
        });
    }
    function renderNext() {
        blocks('next').forEach(function (b) {
            var list = b.querySelector('.eter-list');
            var count = parseInt(b.getAttribute('data-count'), 10) || 5;
            var times = b.getAttribute('data-times') === '1';
            list.textContent = '';
            var items = (state.next || []).slice(0, count);
            if (!items.length) {
                list.appendChild(emptyItem(state.online ? T.empty : T.offline));
                return;
            }
            items.forEach(function (t) {
                var li = el('li', 'eter-item' + (t.request ? ' eter-is-request' : ''));
                if (times) li.appendChild(el('span', 'eter-time', t.start ? hhmm(t.start) : ''));
                li.appendChild(track(t));
                list.appendChild(li);
            });
        });
    }
    function renderRecent() {
        blocks('recent').forEach(function (b) {
            var list = b.querySelector('.eter-list');
            var count = parseInt(b.getAttribute('data-count'), 10) || 5;
            var times = b.getAttribute('data-times') === '1';
            list.textContent = '';
            var items = (state.recent || []).slice(0, count);
            if (!items.length) { list.appendChild(emptyItem(T.noRecent)); return; }
            items.forEach(function (t) {
                var li = el('li', 'eter-item' + (t.request ? ' eter-is-request' : ''));
                if (times) li.appendChild(el('span', 'eter-time', t.start ? hhmm(t.start) : ''));
                li.appendChild(track(t));
                list.appendChild(li);
            });
        });
    }
    function renderTop() {
        blocks('top').forEach(function (b) {
            var list = b.querySelector('.eter-list');
            var period = b.getAttribute('data-period') || 'week';
            var count = parseInt(b.getAttribute('data-count'), 10) || 10;
            var plays = b.getAttribute('data-plays') === '1';
            var items = ((state.top || {})[period] || []).slice(0, count);
            list.textContent = '';
            if (!items.length) { list.appendChild(emptyItem(T.noTop)); return; }
            items.forEach(function (t, i) {
                var li = el('li', 'eter-item');
                li.appendChild(position(i + 1));
                li.appendChild(track(t));
                if (plays) li.appendChild(el('span', 'eter-plays', t.plays === 1 ? T.play1 : T.plays.replace('%d', t.plays)));
                list.appendChild(li);
            });
        });
    }
    function renderRequested() {
        blocks('requested').forEach(function (b) {
            var list = b.querySelector('.eter-list');
            var period = b.getAttribute('data-period') || 'month';
            var count = parseInt(b.getAttribute('data-count'), 10) || 10;
            var counts = b.getAttribute('data-counts') === '1';
            var items = ((state.requested || {})[period] || []).slice(0, count);
            list.textContent = '';
            if (!items.length) { list.appendChild(emptyItem(T.noRequested)); return; }
            items.forEach(function (t, i) {
                var li = el('li', 'eter-item');
                li.appendChild(position(i + 1));
                li.appendChild(track(t));
                if (counts) li.appendChild(el('span', 'eter-plays eter-request-count', t.count === 1 ? T.request1 : T.requests.replace('%d', t.count)));
                list.appendChild(li);
            });
        });
    }
    function renderRequestOpen() {
        blocks('request').forEach(function (b) {
            var open = !!(state.requests && state.requests.open);
            b.querySelector('.eter-open').hidden = !open;
            var closed = b.querySelector('.eter-closed');
            closed.hidden = open;
            closed.textContent = state.online ? T.closed : T.offline;
        });
    }
    function render() {
        renderNow();
        renderNext();
        renderRecent();
        renderTop();
        renderRequested();
        renderRequestOpen();
    }

    function refresh() {
        fetch(url('status'), { cache: 'no-store', credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (s) {
                if (!s || typeof s !== 'object' || !('online' in s)) return;
                state = s;
                if (s.server_time) skew = s.server_time - Date.now();
                render();
            })
            .catch(function () { /* keep showing the last state */ });
    }

    // ---- Song request ---------------------------------------------------------------------------------------------
    var mine = null;          // {id, title, artist, status} – the last request placed from this page
    function showMine() {
        blocks('request').forEach(function (b) {
            var box = b.querySelector('.eter-mine');
            if (!mine) { box.hidden = true; return; }
            box.hidden = false;
            box.textContent = '';
            var name = (mine.artist ? mine.artist + ' – ' : '') + mine.title;
            box.appendChild(el('div', 'eter-mine-title', T.yourRequest.replace('%s', name)));
            box.appendChild(el('div', 'eter-mine-status eter-status-' + mine.status, T.status[mine.status] || mine.status));
        });
    }
    function pollMine() {
        if (!mine || ['played', 'rejected', 'invalid', 'removed'].indexOf(mine.status) >= 0) return;
        fetch(url('request/' + mine.id), { cache: 'no-store', credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (s) { if (s && s.status && mine && s.id === mine.id) { mine.status = s.status; showMine(); } })
            .catch(function () {});
    }
    function place(item, button, msgBox, done) {
        button.disabled = true;
        button.textContent = T.sending;
        fetch(url('request'), {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ item: item.id })
        })
            .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
            .then(function (res) {
                if (!res.ok) {
                    button.disabled = false;
                    button.textContent = T.request;
                    msgBox.textContent = (res.j && res.j.message) || T.error;
                    return;
                }
                mine = { id: res.j.id, title: res.j.title, artist: res.j.artist, status: res.j.status };
                showMine();
                if (done) done();           // the search results make room for the request box
            })
            .catch(function () {
                button.disabled = false;
                button.textContent = T.request;
                msgBox.textContent = T.error;
            });
    }
    function setupRequest(b) {
        var input = b.querySelector('.eter-search');
        var results = b.querySelector('.eter-results');
        var timer = null, seq = 0;

        // Empties the list and cancels a search that is still on its way.
        function clearResults() {
            clearTimeout(timer);
            seq++;
            results.textContent = '';
        }
        function addResult(it) {
            var li = el('li', 'eter-item');
            var label = el('span', 'eter-result');
            label.appendChild(track(it));
            var btn = el('button', 'eter-button', T.request);
            btn.type = 'button';
            var msg = el('div', 'eter-error');
            btn.addEventListener('click', function () {
                place(it, btn, msg, function () { clearResults(); input.value = ''; });
            });
            li.appendChild(label);
            li.appendChild(btn);
            li.appendChild(msg);
            results.appendChild(li);
        }
        // One page of results (50). While there are more, the last row says so and has a "Show more" button.
        function search(q, page, moreButton) {
            var my = ++seq;
            fetch(url('search', 'q=' + encodeURIComponent(q) + '&page=' + page), { cache: 'no-store', credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    if (my !== seq) return;
                    var old = results.querySelector('.eter-more-row');
                    if (old) old.parentNode.removeChild(old);
                    if (page === 1) results.textContent = '';
                    if (!res.open) { state.requests = { open: false, enabled: true }; renderRequestOpen(); return; }
                    if (!res.items.length && page === 1) { results.appendChild(emptyItem(T.noResults)); return; }
                    res.items.forEach(addResult);
                    var shown = results.querySelectorAll('.eter-item:not(.eter-more-row)').length;
                    if (res.total > shown) {
                        var row = el('li', 'eter-item eter-more-row');
                        row.appendChild(el('span', 'eter-results-info eter-muted', T.resultsInfo.replace('%1$d', shown).replace('%2$d', res.total)));
                        var more = el('button', 'eter-button eter-more', T.showMore);
                        more.type = 'button';
                        more.addEventListener('click', function () { more.disabled = true; search(q, page + 1, more); });
                        row.appendChild(more);
                        results.appendChild(row);
                    }
                })
                .catch(function () { if (moreButton) moreButton.disabled = false; });
        }
        input.addEventListener('input', function () {
            clearTimeout(timer);
            var q = input.value.trim();
            if (q.length < 2) { clearResults(); return; }
            timer = setTimeout(function () { search(q, 1); }, 300);
        });
    }

    function start() {
        render();
        blocks('request').forEach(setupRequest);
        var every = Math.max(5, cfg.refresh || 10) * 1000;
        setInterval(function () { if (!document.hidden) { refresh(); pollMine(); } }, every);
        setInterval(progress, 1000);
        document.addEventListener('visibilitychange', function () { if (!document.hidden) refresh(); });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
})();
