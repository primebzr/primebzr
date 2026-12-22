/* PrimeBzr date picker: turns every <input type="date"> into a styled calendar.
   The form still sends the same name with a YYYY-MM-DD value (a hidden input keeps it). No dependencies. */
(function () {
    'use strict';
    var MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
    var DAYS = ['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'];
    var pop = null, back = null, cur = null, view = null;

    function pad(n) { return (n < 10 ? '0' : '') + n; }
    function ymd(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
    function parse(s) {
        var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(s || '');
        return m ? new Date(+m[1], +m[2] - 1, +m[3]) : null;
    }
    function nice(s) {
        var d = parse(s);
        return d ? pad(d.getDate()) + ' ' + MONTHS[d.getMonth()].slice(0, 3) + ' ' + d.getFullYear() : '';
    }
    function isPhone() { return window.matchMedia('(max-width: 575.98px)').matches; }

    function enhance(input) {
        if (input.getAttribute('data-pb-dp') || !input.name) { return; }
        var hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = input.name;
        hidden.value = input.value;
        if (input.required) { input.setAttribute('aria-required', 'true'); }
        input.setAttribute('data-pb-dp', '1');
        input.setAttribute('data-name', input.name);
        input.removeAttribute('name');
        input.type = 'text';
        input.readOnly = true;
        input.setAttribute('inputmode', 'none');
        input.setAttribute('autocomplete', 'off');
        input.setAttribute('aria-haspopup', 'dialog');
        input.classList.add('pb-dp');
        if (!input.placeholder) { input.placeholder = 'Select date'; }
        input.value = nice(hidden.value);
        input.parentNode.insertBefore(hidden, input.nextSibling);
        input._pbHidden = hidden;
        input.addEventListener('click', function () { open(input); });
        input.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ' || e.key === 'ArrowDown') { e.preventDefault(); open(input); }
            if (e.key === 'Backspace' || e.key === 'Delete') { e.preventDefault(); set(input, ''); }
        });
    }

    function set(input, value) {
        var h = input._pbHidden;
        h.value = value;
        input.value = nice(value);
        h.dispatchEvent(new Event('change', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
    }

    function build() {
        back = document.createElement('div');
        back.className = 'pb-dp-back';
        back.addEventListener('click', close);
        pop = document.createElement('div');
        pop.className = 'pb-dp-pop';
        pop.setAttribute('role', 'dialog');
        pop.setAttribute('aria-label', 'Choose a date');
        pop.addEventListener('mousedown', function (e) { e.preventDefault(); });
        pop.addEventListener('click', onClick);
        pop.addEventListener('change', function (e) {
            if (e.target.name === 'm') { view.setMonth(+e.target.value); }
            if (e.target.name === 'y') { view.setFullYear(+e.target.value); }
            draw();
        });
        document.body.appendChild(back);
        document.body.appendChild(pop);
    }

    function limits() {
        return { min: parse(cur.getAttribute('min')), max: parse(cur.getAttribute('max')) };
    }

    function draw() {
        var lim = limits(), sel = cur._pbHidden.value, today = ymd(new Date());
        var y = view.getFullYear(), m = view.getMonth();
        var y0 = lim.min ? lim.min.getFullYear() : Math.min(y, new Date().getFullYear()) - 10;
        var y1 = lim.max ? lim.max.getFullYear() : Math.max(y, new Date().getFullYear()) + 5;
        var label = cur.closest('div') && cur.closest('div').querySelector('label');
        var h = '<div class="pb-dp-head">';
        if (isPhone()) { h += '<div class="pb-dp-title">' + (label ? label.textContent : 'Choose a date') + '</div>'; }
        h += '<div class="pb-dp-nav"><button type="button" class="pb-dp-arrow" data-go="-1" aria-label="Previous month"><i class="ri-arrow-left-s-line"></i></button>';
        h += '<select name="m" aria-label="Month">';
        MONTHS.forEach(function (n, i) { h += '<option value="' + i + '"' + (i === m ? ' selected' : '') + '>' + n + '</option>'; });
        h += '</select><select name="y" aria-label="Year">';
        for (var yy = y1; yy >= y0; yy--) { h += '<option' + (yy === y ? ' selected' : '') + '>' + yy + '</option>'; }
        h += '</select><button type="button" class="pb-dp-arrow" data-go="1" aria-label="Next month"><i class="ri-arrow-right-s-line"></i></button></div></div>';
        h += '<div class="pb-dp-grid">';
        DAYS.forEach(function (d) { h += '<span class="pb-dp-wd">' + d + '</span>'; });
        var first = new Date(y, m, 1), lead = (first.getDay() + 6) % 7, count = new Date(y, m + 1, 0).getDate();
        for (var i = 0; i < lead; i++) { h += '<span></span>'; }
        for (var d = 1; d <= count; d++) {
            var dt = new Date(y, m, d), v = ymd(dt);
            var off = (lim.min && dt < lim.min) || (lim.max && dt > lim.max);
            h += '<button type="button" class="pb-dp-day' + (v === sel ? ' on' : '') + (v === today ? ' today' : '') + '" data-v="' + v + '"' + (off ? ' disabled' : '') + '>' + d + '</button>';
        }
        h += '</div><div class="pb-dp-foot"><button type="button" data-act="clear">Clear</button>';
        var t = new Date(); t.setHours(0, 0, 0, 0);
        var tOff = (lim.min && t < lim.min) || (lim.max && t > lim.max);
        h += '<button type="button" data-act="today"' + (tOff ? ' disabled' : '') + '>Today</button></div>';
        pop.innerHTML = h;
        var prev = new Date(y, m, 0), next = new Date(y, m + 1, 1);
        pop.querySelector('[data-go="-1"]').disabled = !!(lim.min && prev < lim.min);
        pop.querySelector('[data-go="1"]').disabled = !!(lim.max && next > lim.max);
    }

    function place() {
        if (isPhone()) { pop.classList.add('sheet'); pop.style.left = pop.style.top = ''; return; }
        pop.classList.remove('sheet');
        var r = cur.getBoundingClientRect(), w = pop.offsetWidth, hh = pop.offsetHeight;
        var left = Math.min(Math.max(8, r.left), window.innerWidth - w - 8);
        var top = r.bottom + 6;
        if (top + hh > window.innerHeight - 8 && r.top - hh - 6 > 8) { top = r.top - hh - 6; }
        pop.style.left = left + 'px';
        pop.style.top = top + 'px';
    }

    function open(input) {
        if (!pop) { build(); }
        cur = input;
        var s = parse(input._pbHidden.value) || parse(input.getAttribute('max')) || new Date();
        if (!input._pbHidden.value) {
            var t = new Date(), mx = parse(input.getAttribute('max'));
            if (!mx || t <= mx) { s = t; }
        }
        view = new Date(s.getFullYear(), s.getMonth(), 1);
        draw();
        pop.classList.add('show');
        back.classList.toggle('show', isPhone());
        place();
        var f = pop.querySelector('.pb-dp-day.on') || pop.querySelector('.pb-dp-day.today') || pop.querySelector('.pb-dp-day:not([disabled])');
        if (f && !isPhone()) { f.focus({ preventScroll: true }); }
    }

    function close() {
        if (!pop) { return; }
        pop.classList.remove('show');
        back.classList.remove('show');
        if (cur) { cur.focus({ preventScroll: true }); }
        cur = null;
    }

    function onClick(e) {
        var b = e.target.closest('button');
        if (!b || b.disabled) { return; }
        if (b.hasAttribute('data-go')) { view.setMonth(view.getMonth() + +b.getAttribute('data-go')); draw(); return; }
        if (b.hasAttribute('data-v')) { set(cur, b.getAttribute('data-v')); close(); return; }
        var a = b.getAttribute('data-act');
        if (a === 'clear') { set(cur, ''); close(); }
        if (a === 'today') { set(cur, ymd(new Date())); close(); }
    }

    document.addEventListener('keydown', function (e) {
        if (!cur || !pop.classList.contains('show')) { return; }
        if (e.key === 'Escape') { close(); return; }
        var a = document.activeElement;
        if (!a || !a.classList || !a.classList.contains('pb-dp-day')) { return; }
        var step = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 }[e.key];
        if (!step) { return; }
        e.preventDefault();
        var d = parse(a.getAttribute('data-v'));
        d.setDate(d.getDate() + step);
        if (d.getMonth() !== view.getMonth()) { view = new Date(d.getFullYear(), d.getMonth(), 1); draw(); }
        var n = pop.querySelector('[data-v="' + ymd(d) + '"]');
        if (n && !n.disabled) { n.focus(); }
    });
    document.addEventListener('mousedown', function (e) {
        if (cur && pop && !pop.contains(e.target) && e.target !== cur) { close(); }
    });
    window.addEventListener('resize', function () { if (cur) { place(); } });
    window.addEventListener('scroll', function () { if (cur && !isPhone()) { place(); } }, true);

    function scan(root) {
        Array.prototype.forEach.call((root || document).querySelectorAll('input[type=date]'), enhance);
    }
    window.PBDate = { scan: scan, open: open };
    if (document.readyState !== 'loading') { scan(); } else { document.addEventListener('DOMContentLoaded', function () { scan(); }); }
    document.addEventListener('pb:load', function (e) { scan(e.detail && e.detail.root); close(); });
})();
