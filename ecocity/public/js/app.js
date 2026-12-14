/*
 * EcoCity — прогрессивное улучшение. Весь контент и все функции работают без JavaScript;
 * скрипт только добавляет подтверждение опасных действий и выделение ссылки-приглашения.
 */
document.addEventListener('submit', function (event) {
    var form = event.target;
    var message = form.getAttribute('data-confirm');
    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});

document.addEventListener('DOMContentLoaded', function () {
    var copy = document.querySelector('.copy-field');
    if (copy) {
        copy.addEventListener('focus', function () { copy.select(); });
    }
});
