(function () {
    'use strict';

    var roleInput = document.getElementById('loginRole');
    var roleContainer = document.querySelector('.tp-role-options');
    var roleOptions = document.querySelectorAll('.tp-role-option');
    var passwordInput = document.getElementById('loginPassword');
    var togglePassword = document.getElementById('togglePassword');
    var form = document.getElementById('loginForm');
    var submitButton = document.getElementById('loginSubmit');

    roleOptions.forEach(function (option) {
        option.addEventListener('click', function () {
            roleOptions.forEach(function (item) {
                var active = item === option;
                item.classList.toggle('is-active', active);
                item.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
            roleInput.value = option.dataset.role;
            roleContainer.dataset.selectedRole = option.dataset.role;
        });
    });

    if (togglePassword && passwordInput) {
        togglePassword.addEventListener('click', function () {
            var showing = passwordInput.type === 'password';
            passwordInput.type = showing ? 'text' : 'password';
            togglePassword.querySelector('i').className = showing ? 'bi bi-eye-slash' : 'bi bi-eye';
            togglePassword.setAttribute('aria-label', showing ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
        });
    }

    if (form && submitButton) {
        form.addEventListener('submit', function () {
            if (!form.checkValidity()) {
                return;
            }
            submitButton.disabled = true;
            submitButton.classList.add('is-loading');
        });
    }
})();
