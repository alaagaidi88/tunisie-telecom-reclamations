// ============================================================
// Tunisie Telecom - Réclamations & Interventions
// Interactions front-end (JS pur, sans librairie)
// ============================================================

document.addEventListener('DOMContentLoaded', function () {

    /* --- Aperçu de la photo avant envoi --- */
    document.querySelectorAll('input[type="file"][data-preview]').forEach(function (input) {
        input.addEventListener('change', function () {
            const previewId = input.getAttribute('data-preview');
            const previewEl = document.getElementById(previewId);
            if (!previewEl) return;
            const file = input.files[0];
            if (!file) { previewEl.style.display = 'none'; return; }
            const reader = new FileReader();
            reader.onload = function (e) {
                previewEl.src = e.target.result;
                previewEl.style.display = 'block';
            };
            reader.readAsDataURL(file);
        });
    });

    /* --- Sélecteur visuel de niveau d'urgence --- */
    document.querySelectorAll('.urgence-option').forEach(function (opt) {
        opt.addEventListener('click', function () {
            const group = opt.closest('.urgence-picker');
            group.querySelectorAll('.urgence-option').forEach(o => o.classList.remove('checked'));
            opt.classList.add('checked');
            opt.querySelector('input').checked = true;
        });
    });

    /* --- Ouverture / fermeture des modales --- */
    document.querySelectorAll('[data-open-modal]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const modal = document.getElementById(btn.getAttribute('data-open-modal'));
            if (modal) modal.classList.add('open');
        });
    });
    document.querySelectorAll('[data-close-modal]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            btn.closest('.modal-overlay').classList.remove('open');
        });
    });

    /* --- Confirmation avant action sensible --- */
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            if (!confirm(el.getAttribute('data-confirm'))) {
                e.preventDefault();
            }
        });
    });

    /* --- Menu mobile (sidebar) --- */
    const toggle = document.getElementById('mobileMenuToggle');
    const sidebar = document.querySelector('.sidebar');
    if (toggle && sidebar) {
        toggle.addEventListener('click', function () {
            sidebar.style.display = (sidebar.style.display === 'flex') ? 'none' : 'flex';
        });
    }
});
