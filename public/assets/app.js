// Pop-up sheets, small form helpers. No libraries.
(function () {
    var each = function (sel, fn) { document.querySelectorAll(sel).forEach(fn); };

    function openSheet(id) {
        var open = document.querySelector('dialog[open]');
        if (open) { open.close(); }
        var d = document.getElementById(id);
        if (d && d.showModal) { d.showModal(); }
    }
    // Closing a sheet that was opened by the address (add / edit) returns to the plain page.
    function closeSheet(d) {
        var back = d.getAttribute('data-return');
        if (back) { location.replace(back); } else { d.close(); }
    }

    document.addEventListener('click', function (e) {
        var opener = e.target.closest('[data-sheet]');
        if (opener) {
            var kind = opener.getAttribute('data-kind');
            var radio = kind && document.querySelector('#' + opener.getAttribute('data-sheet') + ' [name="entry_kind"][value="' + kind + '"]');
            if (radio) { radio.checked = true; syncMoney(radio); }
            openSheet(opener.getAttribute('data-sheet'));
            return;
        }
        if (e.target.closest('[data-close]')) { closeSheet(e.target.closest('dialog')); return; }
        if (e.target.nodeName === 'DIALOG') {
            var r = e.target.getBoundingClientRect();
            if (e.clientY < r.top || e.clientY > r.bottom || e.clientX < r.left || e.clientX > r.right) { closeSheet(e.target); }
        }
    });
    each('dialog', function (d) {
        d.addEventListener('cancel', function (e) {
            if (e.target === d && d.getAttribute('data-return')) { e.preventDefault(); closeSheet(d); }
        });
    });

    // "Also add to Money" follows the entry type.
    function syncMoney(radio) {
        var form = radio.closest('[data-entry-form]');
        var box = form && form.querySelector('input[name="to_money"]');
        if (box) { box.checked = radio.getAttribute('data-money') === '1'; }
    }

    document.addEventListener('change', function (e) {
        if (e.target.name === 'entry_kind') { syncMoney(e.target); }
        var picker = e.target.closest && e.target.closest('.picker');
        if (picker) {
            var hint = picker.querySelector('.hint');
            if (hint) { hint.hidden = true; }
            if (e.target.name === 'direction') {
                picker.querySelectorAll('[name="category_id"]').forEach(function (c) { c.checked = false; });
            }
        }
    });

    document.addEventListener('submit', function (e) {
        var ask = e.submitter && e.submitter.getAttribute('data-confirm') || e.target.getAttribute('data-confirm');
        if (ask && !window.confirm(ask)) { e.preventDefault(); return; }
        var picker = e.target.querySelector('.picker');
        if (picker && !picker.querySelector('[name="category_id"]:checked')) {
            e.preventDefault();
            var hint = picker.querySelector('.hint');
            hint.hidden = false;
            hint.scrollIntoView({ block: 'center' });
            return;
        }
        // Stop a double tap from saving twice.
        if (e.target.hasAttribute('data-busy')) { e.preventDefault(); return; }
        e.target.setAttribute('data-busy', '');
    });
    window.addEventListener('pageshow', function () {
        each('[data-busy]', function (f) { f.removeAttribute('data-busy'); });
    });

    each('dialog[data-auto]', function (d) { openSheet(d.id); });
    each('.toast', function (t) {
        // A message must sit above an open sheet.
        var open = document.querySelector('dialog[open]');
        if (open) { open.appendChild(t); }
        setTimeout(function () { t.style.opacity = '0'; }, t.classList.contains('toast-error') ? 7000 : 3200);
        setTimeout(function () { t.remove(); }, 7600);
    });
})();
