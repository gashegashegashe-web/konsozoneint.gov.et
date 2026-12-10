document.addEventListener('DOMContentLoaded', function () {
    var toggleButton = document.getElementById('togglePasswordVisibility');
    var passwordInput = document.getElementById('adminPassword');

    if (!toggleButton || !passwordInput) {
        return;
    }

    var icon = toggleButton.querySelector('i');
    toggleButton.addEventListener('click', function () {
        var showPassword = passwordInput.type === 'password';
        passwordInput.type = showPassword ? 'text' : 'password';
        toggleButton.setAttribute('aria-pressed', String(showPassword));
        toggleButton.setAttribute('aria-label', showPassword ? 'Hide password' : 'Show password');

        if (icon) {
            icon.classList.toggle('bi-eye', !showPassword);
            icon.classList.toggle('bi-eye-slash', showPassword);
        }
    });
});
