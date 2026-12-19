document.addEventListener('DOMContentLoaded', function() {
    // Form validation for login page
    const loginForm = document.querySelector('#login-form');
    if (loginForm) {
        loginForm.addEventListener('submit', function(e) {
            const emailInput = document.querySelector('#email');
            if (!emailInput.value.trim()) {
                e.preventDefault();
                alert('Please enter your email address');
                emailInput.focus();
            }
        });
    }

    // Form validation for password page
    const passwordForm = document.querySelector('#password-form');
    if (passwordForm) {
        passwordForm.addEventListener('submit', function(e) {
            const passwordInput = document.querySelector('#password');
            if (!passwordInput.value.trim()) {
                e.preventDefault();
                alert('Please enter your password');
                passwordInput.focus();
            }
        });
    }

    // Show/hide password toggle (optional)
    const togglePassword = document.querySelector('#toggle-password');
    if (togglePassword) {
        togglePassword.addEventListener('click', function() {
            const passwordInput = document.querySelector('#password');
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            this.textContent = type === 'password' ? 'Show' : 'Hide';
        });
    }
});