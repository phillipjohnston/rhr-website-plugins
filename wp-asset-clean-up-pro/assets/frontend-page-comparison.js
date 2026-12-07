/* The embedded manager reads measurements from the actual top-level page. */
(function () {
    'use strict';
    var panel = document.querySelector('.wpacu-load-comparison');
    if (!panel || !window.frameElement || window.frameElement.id !== 'wpacu-frontend-manager-frame') { return; }
    var host = window.parent, labels = JSON.parse(panel.dataset.labels), server = JSON.parse(panel.dataset.metrics);
    var store = 'wpacu-frontend-comparison-v2', scope = panel.dataset.scope, lifetime = 30 * 60 * 1000, current, pair;
    var fields = Object.keys(labels), cards = panel.querySelector('.wpacu-load-cards');
    function read() {
        try {
            var entry = JSON.parse(host.sessionStorage.getItem(store));
            if (entry && entry.scope === scope && entry.before && server.time >= entry.before.time && server.time - entry.before.time < lifetime) { return entry; }
        } catch (error) { /* Storage is optional. */ }
        return null;
    }
    function write(entry) {
        try { host.sessionStorage.setItem(store, JSON.stringify(entry)); } catch (error) { /* Current load still works. */ }
    }
    function emojiFallbackUrls() {
        var settings = host._wpemojiSettings;
        if (!settings || !settings.supports || settings.supports.everything !== false || !settings.source) { return []; }
        var source = settings.source, urls = [];
        var files = source.concatemoji ? [source.concatemoji] : (source.twemoji && source.wpemoji ? [source.twemoji, source.wpemoji] : []);
        files.forEach(function (file) {
            if (typeof file !== 'string' || !file) { return; }
            try {
                var url = new URL(file, host.document.baseURI);
                url.hash = '';
                urls.push(url.href);
            } catch (error) { /* An unusable loader URL cannot identify a request. */ }
        });
        return urls;
    }
    function measured() {
        var result = Object.assign({}, server), perf = host.performance;
        if (!perf || !perf.getEntriesByType) { return result; }
        var nav = perf.getEntriesByType('navigation')[0], resources = perf.getEntriesByType('resource');
        result.css = result.js = result.assetBytes = result.pageBytes = 0;
        result.pagePartial = !nav || !(nav.encodedBodySize > 0);
        result.assetPartial = false;
        if (!result.pagePartial) { result.pageBytes = nav.encodedBodySize; }
        var styles = Array.from(host.document.styleSheets, function (sheet) { return sheet.href; });
        var emojiFiles = emojiFallbackUrls();
        resources.forEach(function (r) {
            var type = r.initiatorType, name = r.name.split(/[?#]/)[0];
            // Ignore AJAX, beacons and nested browsing contexts in page-weight totals.
            if (['fetch','xmlhttprequest','beacon','iframe'].indexOf(type) >= 0) { return; }
            // Core's emoji capability check can start this request on either side of the page load.
            if (type === 'script' && emojiFiles.indexOf(r.name.split('#')[0]) >= 0) { return; }
            var css = /\.css$/i.test(name) || /\/load-styles\.php$/i.test(name) || styles.indexOf(r.name) >= 0;
            var js = type === 'script' || /\.(?:js|mjs)$/i.test(name);
            if (css) { result.css++; }
            if (js) { result.js++; }
            if (r.encodedBodySize > 0) {
                result.pageBytes += r.encodedBodySize;
                if (css || js) { result.assetBytes += r.encodedBodySize; }
            } else {
                result.pagePartial = true;
                if (css || js) { result.assetPartial = true; }
            }
        });
        // The browser may have reached its resource timing buffer limit.
        if (resources.length >= 250) { result.countPartial = result.pagePartial = result.assetPartial = true; }
        if (result.pagePartial && !result.pageBytes) { result.pageBytes = null; }
        if (result.assetPartial && !result.assetBytes) { result.assetBytes = null; }
        return result;
    }
    function element(tag, value) {
        var node = document.createElement(tag);
        if (value !== undefined) { node.textContent = value; }
        return node;
    }
    function partial(data, key) {
        return key === 'pageBytes' && data.pagePartial || key === 'assetBytes' && data.assetPartial
            || (key === 'css' || key === 'js') && data.countPartial;
    }
    var numberFormat = new Intl.NumberFormat(undefined, {maximumFractionDigits: 2});
    var locale = numberFormat.resolvedOptions().locale;
    var dateFormat = new Intl.DateTimeFormat(/^en(?:-|$)/i.test(locale) ? 'en-GB' : locale, {
        day: 'numeric', month: 'long', year: 'numeric'
    });
    var timeFormat = new Intl.DateTimeFormat(locale, {
        hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23'
    });
    function appendValue(target, key, number) {
        var unit = '';
        if (key === 'pageBytes' || key === 'assetBytes') {
            unit = number >= 1048576 ? ' MiB' : ' KiB';
            number /= unit === ' MiB' ? 1048576 : 1024;
        }
        if (key === 'memory') { unit = ' MiB'; }
        if (key === 'php' || key === 'cpu') { unit = ' ms'; }
        numberFormat.formatToParts(number).forEach(function (part) {
            if (part.type === 'fraction') {
                var digits = element('span', part.value);
                digits.className = 'wpacu-load-fraction';
                target.appendChild(digits);
            } else {
                target.appendChild(document.createTextNode(part.value));
            }
        });
        target.appendChild(document.createTextNode(unit));
    }
    function card(title, data, before) {
        var block = element('section'), heading = element('h3', title + ' '), time = element('time'), list = element('dl');
        block.className = 'wpacu-load-card' + (before ? ' is-after' : '');
        var loadedAt = new Date(data.time);
        time.dateTime = loadedAt.toISOString();
        time.textContent = dateFormat.format(loadedAt) + ', ' + timeFormat.format(loadedAt);
        heading.appendChild(time);
        block.appendChild(heading);
        fields.forEach(function (key) {
            if (typeof data[key] !== 'number') { return; }
            var row = element('div'), amount = element('dd');
            appendValue(amount, key, data[key]);
            if (partial(data, key)) { amount.appendChild(element('small', panel.dataset.partial)); }
            row.appendChild(element('dt', labels[key])); row.appendChild(amount);
            if (before && typeof before[key] === 'number' && !partial(before, key) && !partial(data, key)) {
                var diff = data[key] - before[key];
                if (diff) {
                    var change = element('small', diff > 0 ? '+' : '−');
                    appendValue(change, key, Math.abs(diff));
                    if (key !== 'plugins') { change.className = diff > 0 ? 'is-higher' : 'is-lower'; }
                    amount.appendChild(change);
                }
            }
            list.appendChild(row);
        });
        block.appendChild(list); return block;
    }
    function display() {
        cards.textContent = '';
        panel.querySelector('[data-comparison-intro]').hidden = !!pair;
        panel.querySelector('[data-comparison-result]').hidden = !pair;
        if (pair) {
            cards.appendChild(card(panel.dataset.before, pair.before));
            cards.appendChild(card(panel.dataset.after, pair.after, pair.before));
        } else { cards.appendChild(card(panel.dataset.current, current)); }
    }
    function ready() {
        current = measured();
        var entry = read(), receipt = new URL(host.location.href).searchParams.get('wpacu_compare_save');
        if (entry && entry.token && entry.token === receipt && entry.before.time < current.time) {
            pair = {scope:scope, before:entry.before, after:current}; write(pair);
        } else if (entry && entry.after) { pair = entry; }
        display();
    }
    if (host.document.readyState === 'complete') { ready(); }
    else { host.addEventListener('load', ready, {once:true}); }
    // Only a confirmed save on the same page can turn this snapshot into Before.
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!current || event.defaultPrevented || !['wpacu-frontend-form','wpacu-plugins-frontend-form'].includes(form.id) || !window.crypto) { return; }
        var bytes = new Uint8Array(16);
        window.crypto.getRandomValues(bytes);
        var token = Array.from(bytes, function (b) { return ('0' + b.toString(16)).slice(-2); }).join('');
        var input = form.querySelector('[name="wpacu_compare_save"]');
        if (!input) { input = document.createElement('input'); input.type = 'hidden'; input.name = 'wpacu_compare_save'; form.appendChild(input); }
        input.value = token;
        write({scope:scope, before:current, token:token});
    });
    var review = panel.querySelector('[data-review-plugins]');
    if (review) {
        review.addEventListener('click', function () {
            var tab = document.querySelector('[data-wpacu-manager-tab="plugins"]');
            if (tab) { tab.click(); }
        });
    }
}());
