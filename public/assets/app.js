// Tiny progressive enhancements. The app works without JavaScript.
document.addEventListener('submit', function (e) {
    var msg = e.target.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) {
        e.preventDefault();
    }
});

// Account entry form: tick "Also add to Money" to suit the chosen entry type.
document.addEventListener('change', function (e) {
    var t = e.target;
    if (t.name === 'entry_kind') {
        var form = t.closest('[data-entry-form]');
        var box = form && form.querySelector('input[name="to_money"]');
        if (box) { box.checked = t.getAttribute('data-money') === '1'; }
    }
});

// Hide the success message after a few seconds.
window.addEventListener('DOMContentLoaded', function () {
    var flash = document.querySelector('.flash-ok');
    if (flash) {
        setTimeout(function () { flash.style.transition = 'opacity .4s'; flash.style.opacity = '0'; }, 3500);
        setTimeout(function () { flash.remove(); }, 4000);
    }
});
