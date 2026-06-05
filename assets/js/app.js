// Navegação mobile (drawer) + utilidades
(function () {
    var toggle = document.getElementById('navToggle');
    var nav = document.getElementById('sideNav');
    var overlay = document.getElementById('navOverlay');

    function openNav() {
        if (nav) nav.classList.add('open');
        if (overlay) overlay.classList.add('show');
    }
    function closeNav() {
        if (nav) nav.classList.remove('open');
        if (overlay) overlay.classList.remove('show');
    }
    if (toggle) toggle.addEventListener('click', openNav);
    if (overlay) overlay.addEventListener('click', closeNav);

    // Confirmação para ações destrutivas
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            if (!confirm(el.getAttribute('data-confirm'))) {
                e.preventDefault();
            }
        });
    });

    // Placa sempre em maiúsculas
    document.querySelectorAll('input[data-upper]').forEach(function (el) {
        el.addEventListener('input', function () {
            el.value = el.value.toUpperCase();
        });
    });
})();
