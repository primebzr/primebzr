/*
 * PrimeBzr select: turns every <select class="form-select"> into a clean dropdown with search.
 * The real <select> stays in the form (hidden), so posting, validation and onchange keep working.
 * Phones get a bottom sheet. Add data-native to a select to keep the browser one.
 */
(function () {
    'use strict';
    if (window.PBSelect) { return; }
    var open = null; // { sel, btn, pop, items, active }
    var desc = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value');
    var idxDesc = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'selectedIndex');

    function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
    function isPhone() { return window.matchMedia('(max-width: 575.98px)').matches; }
    function label(sel) {
        var o = sel.options[sel.selectedIndex];
        return o ? o.text : '';
    }
    function sync(sel) {
        var btn = sel._pbBtn;
        if (!btn) { return; }
        var t = label(sel);
        btn.querySelector('.pb-sel-val').textContent = t || ' ';
        btn.classList.toggle('is-empty', !sel.value);
        btn.disabled = sel.disabled;
    }

    function build(sel) {
        if (sel._pbBtn || sel.multiple || sel.hasAttribute('data-native') || sel.size > 1 || sel.closest('[data-native-selects]')) { return; }
        var wrap = document.createElement('div');
        wrap.className = 'pb-sel';
        if (sel.classList.contains('form-select-sm')) { wrap.classList.add('pb-sel-sm'); }
        var inline = sel.style.width || sel.getAttribute('style');
        sel.parentNode.insertBefore(wrap, sel);
        wrap.appendChild(sel);
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'form-select pb-sel-btn' + (sel.classList.contains('form-select-sm') ? ' form-select-sm' : '') + (sel.classList.contains('form-select-lg') ? ' form-select-lg' : '');
        btn.setAttribute('aria-haspopup', 'listbox');
        btn.setAttribute('aria-expanded', 'false');
        if (sel.id) {
            var lab = document.querySelector('label[for="' + sel.id + '"]');
            if (lab) { lab.addEventListener('click', function (e) { e.preventDefault(); btn.focus(); }); }
        }
        if (sel.getAttribute('aria-label')) { btn.setAttribute('aria-label', sel.getAttribute('aria-label')); }
        btn.innerHTML = '<span class="pb-sel-val"></span>';
        if (inline) { wrap.setAttribute('style', inline); }
        wrap.appendChild(btn);
        sel.classList.add('pb-sel-native');
        sel.tabIndex = -1;
        sel.setAttribute('aria-hidden', 'true');
        sel._pbBtn = btn;
        btn._pbSel = sel;
        // Code that sets .value or .selectedIndex directly also updates the button.
        try {
            Object.defineProperty(sel, 'value', { configurable: true, get: function () { return desc.get.call(this); }, set: function (v) { desc.set.call(this, v); sync(this); } });
            Object.defineProperty(sel, 'selectedIndex', { configurable: true, get: function () { return idxDesc.get.call(this); }, set: function (v) { idxDesc.set.call(this, v); sync(this); } });
        } catch (e) {}
        sel.addEventListener('change', function () { sync(sel); });
        sel.addEventListener('invalid', function () { btn.classList.add('is-invalid'); });
        btn.addEventListener('click', function () { if (open && open.sel === sel) { close(); } else { show(sel); } });
        btn.addEventListener('keydown', function (e) {
            if (['ArrowDown', 'ArrowUp', 'Enter', ' '].indexOf(e.key) > -1) { e.preventDefault(); show(sel); }
        });
        sync(sel);
    }

    function show(sel) {
        close();
        var btn = sel._pbBtn;
        var phone = isPhone();
        var pop = document.createElement('div');
        pop.className = 'pb-sel-pop' + (phone ? ' is-sheet' : '');
        pop.setAttribute('role', 'listbox');
        var many = sel.hasAttribute('data-search') ? sel.getAttribute('data-search') !== '0' : sel.options.length > 8;
        var addUrl = sel.getAttribute('data-add-url');
        var head = '';
        if (phone) {
            var lab = sel.id ? document.querySelector('label[for="' + sel.id + '"]') : null;
            if (!lab) { var w = sel.parentNode, col = w.parentNode && w.parentNode.closest('.col, [class*="col-"], .mb-3, .form-group'); lab = (col || w.parentNode).querySelector('.form-label, label'); }
            head = '<div class="pb-sel-head"><b>' + esc(lab ? lab.textContent.trim() : 'Choose') + '</b><button type="button" class="pb-sel-x" aria-label="Close">&times;</button></div>';
        }
        var html = head + (many ? '<div class="pb-sel-search"><i class="ri-search-line"></i><input type="text" placeholder="Search…" autocomplete="off" aria-label="Search"></div>' : '') + '<div class="pb-sel-list">';
        var group = null;
        Array.prototype.forEach.call(sel.options, function (o, i) {
            if (o.parentNode.tagName === 'OPTGROUP' && o.parentNode !== group) {
                group = o.parentNode;
                html += '<div class="pb-sel-group">' + esc(group.label) + '</div>';
            }
            if (o.hidden) { return; }
            html += '<div class="pb-sel-opt' + (o.selected ? ' is-sel' : '') + (o.disabled ? ' is-dis' : '') + '" role="option" data-i="' + i + '" aria-selected="' + (o.selected ? 'true' : 'false') + '">'
                + '<span>' + esc(o.text) + '</span><i class="ri-check-line"></i></div>';
        });
        html += '<div class="pb-sel-none" hidden>Nothing found</div></div>';
        if (addUrl) { html += '<a class="pb-sel-add" href="' + esc(addUrl) + '"><i class="ri-add-circle-line"></i> ' + esc(sel.getAttribute('data-add-label') || 'Add new') + '</a>'; }
        pop.innerHTML = html;
        document.body.appendChild(pop);
        var back = null;
        if (phone) {
            back = document.createElement('div');
            back.className = 'pb-sel-back';
            document.body.appendChild(back);
            back.addEventListener('click', close);
            document.documentElement.classList.add('pb-sel-lock');
        }
        open = { sel: sel, btn: btn, pop: pop, back: back, active: -1 };
        btn.setAttribute('aria-expanded', 'true');
        btn.classList.add('is-open');
        btn.classList.remove('is-invalid');
        place();
        var cur = pop.querySelector('.is-sel');
        var list = pop.querySelector('.pb-sel-list');
        if (cur) { list.scrollTop = cur.offsetTop - list.clientHeight / 2 + cur.offsetHeight / 2; setActive(cur); }
        var input = pop.querySelector('.pb-sel-search input');
        if (input && !phone) { input.focus(); } else { pop.tabIndex = -1; pop.focus({ preventScroll: true }); }
        if (input) {
            input.addEventListener('input', function () {
                var q = input.value.trim().toLowerCase(); var shown = 0;
                Array.prototype.forEach.call(pop.querySelectorAll('.pb-sel-opt'), function (el) {
                    var ok = !q || el.textContent.toLowerCase().indexOf(q) > -1;
                    el.hidden = !ok; if (ok) { shown++; }
                });
                Array.prototype.forEach.call(pop.querySelectorAll('.pb-sel-group'), function (g) { g.hidden = !!q; });
                pop.querySelector('.pb-sel-none').hidden = shown > 0;
                var first = pop.querySelector('.pb-sel-opt:not([hidden]):not(.is-dis)'); if (first) { setActive(first); }
            });
        }
        pop.addEventListener('click', function (e) {
            if (e.target.closest('.pb-sel-x')) { close(); return; }
            var opt = e.target.closest('.pb-sel-opt');
            if (opt && !opt.classList.contains('is-dis')) { choose(+opt.getAttribute('data-i')); }
        });
        pop.addEventListener('keydown', keys);
        requestAnimationFrame(function () { pop.classList.add('in'); if (back) { back.classList.add('in'); } });
    }

    function setActive(el) {
        if (!open) { return; }
        var prev = open.pop.querySelector('.is-act'); if (prev) { prev.classList.remove('is-act'); }
        if (el) { el.classList.add('is-act'); el.scrollIntoView({ block: 'nearest' }); }
    }
    function keys(e) {
        if (!open) { return; }
        var opts = Array.prototype.filter.call(open.pop.querySelectorAll('.pb-sel-opt'), function (o) { return !o.hidden && !o.classList.contains('is-dis'); });
        var cur = open.pop.querySelector('.is-act'); var i = opts.indexOf(cur);
        if (e.key === 'ArrowDown') { e.preventDefault(); setActive(opts[Math.min(opts.length - 1, i + 1)]); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); setActive(opts[Math.max(0, i - 1)]); }
        else if (e.key === 'Enter') { e.preventDefault(); if (cur) { choose(+cur.getAttribute('data-i')); } }
        else if (e.key === 'Escape' || e.key === 'Tab') { var b = open.btn; close(); if (e.key === 'Escape') { b.focus(); } }
    }
    function choose(i) {
        var sel = open.sel, btn = open.btn;
        var changed = sel.selectedIndex !== i;
        idxDesc.set.call(sel, i);
        sync(sel);
        close();
        btn.focus({ preventScroll: true });
        if (changed) {
            sel.dispatchEvent(new Event('input', { bubbles: true }));
            sel.dispatchEvent(new Event('change', { bubbles: true }));
        }
    }
    function place() {
        if (!open || open.pop.classList.contains('is-sheet')) { return; }
        var r = open.btn.getBoundingClientRect(), pop = open.pop;
        var w = Math.max(r.width, 180);
        pop.style.minWidth = w + 'px';
        pop.style.maxWidth = Math.max(w, 340) + 'px';
        var ph = pop.offsetHeight, below = window.innerHeight - r.bottom, up = below < ph + 12 && r.top > below;
        pop.style.left = Math.max(8, Math.min(r.left, window.innerWidth - pop.offsetWidth - 8)) + 'px';
        // Opening upwards: anchor the bottom edge, so filtering (a shorter list) keeps it next to the field.
        pop.style.top = up ? 'auto' : (r.bottom + 6) + 'px';
        pop.style.bottom = up ? (window.innerHeight - r.top + 6) + 'px' : 'auto';
        pop.classList.toggle('is-up', up);
    }
    function close() {
        if (!open) { return; }
        var o = open; open = null;
        o.btn.setAttribute('aria-expanded', 'false');
        o.btn.classList.remove('is-open');
        o.pop.remove();
        if (o.back) { o.back.remove(); }
        document.documentElement.classList.remove('pb-sel-lock');
    }

    function init(root) {
        Array.prototype.forEach.call((root || document).querySelectorAll('select.form-select'), build);
    }
    document.addEventListener('mousedown', function (e) {
        if (open && !open.pop.contains(e.target) && !open.btn.contains(e.target)) { close(); }
    }, true);
    window.addEventListener('resize', function () { if (open && !open.pop.classList.contains('is-sheet')) { close(); } });
    window.addEventListener('scroll', function (e) { if (open && !open.pop.contains(e.target)) { place(); } }, true);
    // Forms that reset put the button text back too.
    document.addEventListener('reset', function (e) { setTimeout(function () { Array.prototype.forEach.call(e.target.querySelectorAll('select.pb-sel-native'), sync); }, 0); });
    // Selects added later (modals, DataTables, in-page navigation).
    document.addEventListener('pb:load', function (e) { close(); init(e.detail && e.detail.root); });
    document.addEventListener('shown.bs.modal', function (e) { init(e.target); });
    if (window.MutationObserver) {
        new MutationObserver(function (list) {
            list.forEach(function (m) {
                if (m.target.tagName === 'SELECT' && m.target._pbBtn) { sync(m.target); return; }
                Array.prototype.forEach.call(m.addedNodes, function (n) {
                    if (n.nodeType !== 1) { return; }
                    if (n.matches && n.matches('select.form-select')) { build(n); } else if (n.querySelectorAll) { init(n); }
                });
            });
        }).observe(document.documentElement, { childList: true, subtree: true });
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', function () { init(); }); } else { init(); }
    window.PBSelect = { init: init, close: close, sync: sync };
})();
