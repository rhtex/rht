/*
 * Tamil UI translator. Loaded only when session language is "ta".
 * Requires window.TA_UI_MAP (generated: i18n-ta-map.js).
 * Translates every visible text node, placeholder, title, aria-label and
 * button value on load and on dynamically injected (AJAX / modal) content.
 */
(function () {
    'use strict';
    var RAW = window.TA_UI_MAP || {};
    var map = new Map();
    Object.keys(RAW).forEach(function (k) {
        map.set(k.replace(/\s+/g, ' ').trim().toLowerCase(), RAW[k]);
    });

    var SKIP = { SCRIPT: 1, STYLE: 1, TEXTAREA: 1, CODE: 1, PRE: 1, NOSCRIPT: 1, SVG: 1, CANVAS: 1 };

    function lookup(str) {
        if (!str) return null;
        var s = str.replace(/\s+/g, ' ').trim();
        if (!s || s.length > 120) return null;
        var hit = map.get(s.toLowerCase());
        if (hit) return hit;
        // strip trailing ':' '*' and decorations
        var m = s.match(/^(.*?)(\s*[:*]+\s*)$/);
        if (m) {
            hit = map.get(m[1].trim().toLowerCase());
            if (hit) return hit + m[2].trim();
        }
        // "Label (3)" or "Label (₹...)" -> translate the label part
        m = s.match(/^([A-Za-z][A-Za-z \/&\.\-']+?)\s*(\([^)]*\)|\d[\d,\.]*)$/);
        if (m) {
            hit = map.get(m[1].trim().toLowerCase());
            if (hit) return hit + ' ' + m[2];
        }
        return null;
    }

    function translateTextNode(node) {
        var raw = node.nodeValue;
        if (!raw || !/[A-Za-z]/.test(raw)) return;
        var tr = lookup(raw);
        if (tr) {
            node.nodeValue = raw.match(/^\s*/)[0] + tr + raw.match(/\s*$/)[0];
        }
    }

    function translateAttrs(el) {
        ['placeholder', 'title', 'aria-label', 'data-bs-original-title'].forEach(function (a) {
            if (el.hasAttribute && el.hasAttribute(a)) {
                var tr = lookup(el.getAttribute(a));
                if (tr) el.setAttribute(a, tr);
            }
        });
        if (el.tagName === 'INPUT' && /^(submit|button|reset)$/i.test(el.type || '')) {
            var tv = lookup(el.value);
            if (tv) el.value = tv;
        }
    }

    function translateTree(root) {
        if (!root) return;
        if (root.nodeType === 3) { translateTextNode(root); return; }
        if (root.nodeType !== 1 || SKIP[root.tagName] || (root.closest && root.closest('.notranslate,[data-no-translate]'))) return;
        translateAttrs(root);
        var walker = document.createTreeWalker(root, NodeFilter.SHOW_ELEMENT | NodeFilter.SHOW_TEXT, {
            acceptNode: function (n) {
                if (n.nodeType === 1) {
                    if (SKIP[n.tagName] || (n.classList && n.classList.contains('notranslate')) || n.hasAttribute('data-no-translate')) {
                        return NodeFilter.FILTER_REJECT;
                    }
                    translateAttrs(n);
                    return NodeFilter.FILTER_SKIP;
                }
                return NodeFilter.FILTER_ACCEPT;
            }
        });
        var n;
        while ((n = walker.nextNode())) translateTextNode(n);
    }

    var pending = false, queue = [];
    function flush() {
        pending = false;
        var q = queue; queue = [];
        q.forEach(translateTree);
    }

    function start() {
        // Native dialogs
        var _alert = window.alert, _confirm = window.confirm;
        window.alert = function (m) { return _alert.call(window, lookup(String(m)) || m); };
        window.confirm = function (m) { return _confirm.call(window, lookup(String(m)) || m); };
        translateTree(document.body);
        new MutationObserver(function (muts) {
            muts.forEach(function (m) {
                m.addedNodes.forEach(function (n) { queue.push(n); });
                if (m.type === 'characterData') queue.push(m.target);
            });
            if (!pending) { pending = true; setTimeout(flush, 30); }
        }).observe(document.body, { childList: true, subtree: true, characterData: true });
        // Select2 / DataTables render late
        setTimeout(function () { translateTree(document.body); }, 800);
        setTimeout(function () { translateTree(document.body); }, 2500);
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
})();
