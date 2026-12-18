(function () {
    'use strict';

    var modal = document.getElementById('supplierModal');
    var form = document.getElementById('supplierForm');
    if (modal && form) {
        modal.addEventListener('show.bs.modal', function (event) {
            var trigger = event.relatedTarget;
            var isEdit = trigger && trigger.dataset.mode === 'edit';
            form.reset();
            document.getElementById('supplierId').value = isEdit ? trigger.dataset.id : '0';
            document.getElementById('supplierCompany').value = isEdit ? trigger.dataset.company : '';
            document.getElementById('supplierIce').value = isEdit ? trigger.dataset.ice : '';
            document.getElementById('supplierContact').value = isEdit ? trigger.dataset.contact : '';
            document.getElementById('supplierPhone').value = isEdit ? trigger.dataset.phone : '';
            document.getElementById('supplierEmail').value = isEdit ? trigger.dataset.email : '';
            document.getElementById('supplierAddress').value = isEdit ? trigger.dataset.address : '';
            document.getElementById('supplierCity').value = isEdit ? trigger.dataset.city : '';
            document.getElementById('supplierPassword').value = '';
            document.getElementById('supplierPassword').required = !isEdit;
            document.getElementById('supplierModalTitle').textContent = isEdit ? 'Modifier le fournisseur' : 'Ajouter un fournisseur';
            document.getElementById('supplierPasswordHint').textContent = isEdit
                ? 'Laissez vide pour conserver le mot de passe actuel. Un nouveau mot de passe sera obligatoire à la prochaine connexion.'
                : 'Obligatoire à la création (12 caractères minimum). Le fournisseur devra le changer à la première connexion.';
        });

        modal.addEventListener('shown.bs.modal', function () {
            document.getElementById('supplierCompany').focus();
        });
    }

    var passwordInput = document.getElementById('supplierPassword');
    var toggle = document.getElementById('supplierPasswordToggle');
    if (passwordInput && toggle) {
        toggle.addEventListener('click', function () {
            var show = passwordInput.type === 'password';
            passwordInput.type = show ? 'text' : 'password';
            toggle.querySelector('i').className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
            toggle.setAttribute('aria-label', show ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
        });
    }

    var generate = document.getElementById('supplierPasswordGenerate');
    if (generate && passwordInput) {
        generate.addEventListener('click', function () {
            if (!window.crypto || !window.crypto.getRandomValues) {
                window.alert('La génération sécurisée nécessite un navigateur récent.');
                return;
            }
            var alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%';
            var random = window.crypto.getRandomValues(new Uint8Array(20));
            passwordInput.value = Array.prototype.map.call(random, function (byte) {
                return alphabet[byte % alphabet.length];
            }).join('');
            passwordInput.dispatchEvent(new Event('input', { bubbles: true }));
        });
    }

    var offcanvasElement = document.getElementById('supplierDetails');
    if (offcanvasElement && window.bootstrap && window.bootstrap.Offcanvas) {
        window.bootstrap.Offcanvas.getOrCreateInstance(offcanvasElement).show();
    }
})();
