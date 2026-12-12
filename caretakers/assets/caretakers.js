'use strict';

document.querySelectorAll('[data-print]').forEach(function (button) {
    button.addEventListener('click', function () { window.print(); });
});
document.querySelectorAll('[data-selection-form]').forEach(function (form) {
    const items = Array.from(form.querySelectorAll('input[name="ids[]"]'));
    const all = form.querySelector('[data-select-visible]');
    const count = form.querySelector('[data-selected-count]');
    function update() {
        const selected = items.filter(function (item) { return item.checked; }).length;
        count.textContent = selected + ' selected';
        all.checked = items.length > 0 && selected === items.length;
        all.indeterminate = selected > 0 && selected < items.length;
    }
    all.addEventListener('change', function () {
        items.forEach(function (item) { item.checked = all.checked; });
        update();
    });
    items.forEach(function (item) { item.addEventListener('change', update); });
    // Browser back/forward restoration must not silently restore old selections.
    window.addEventListener('pageshow', function () {
        items.forEach(function (item) { item.checked = false; });
        update();
    });
    update();
});
const errors = document.querySelector('#form-errors');
if (errors) { errors.focus(); }
