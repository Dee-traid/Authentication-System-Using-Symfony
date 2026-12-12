document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('register-form');
    const submitBtn = document.getElementById('btn-register');

    const errorFields = {
        general: document.getElementById('error-general'),
        name: document.getElementById('error-name'),
        email: document.getElementById('error-email'),
        password: document.getElementById('error-password'),
    };

    function clearErrors() {
        Object.values(errorFields).forEach((el) => {
            if (el) el.textContent = '';
        });
    }

    function showErrors(errors) {
        for (const [field, message] of Object.entries(errors)) {
            if (errorFields[field]) {
                errorFields[field].textContent = message;
            }
        }
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearErrors();

        const payload = {
            _csrf_token: document.getElementById('csrf_token').value,
            name: document.getElementById('name').value.trim(),
            email: document.getElementById('email').value.trim(),
            password: document.getElementById('password').value,
        };

        // Optional fast client-side check before hitting the server
        const clientErrors = {};
        if (payload.name.length < 2) {
            clientErrors.name = 'Full name must be at least 2 characters.';
        }
        if (!payload.email.includes('@')) {
            clientErrors.email = 'Please enter a valid email address.';
        }
        if (payload.password.length < 8) {
            clientErrors.password = 'Password must be at least 8 characters long.';
        }

        if (Object.keys(clientErrors).length > 0) {
            showErrors(clientErrors);
            return;
        }

        submitBtn.disabled = true;
        submitBtn.textContent = 'Creating account...';

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                },
                body: JSON.stringify(payload),
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                showErrors(result.errors || { general: 'Registration failed. Please try again.' });
                return;
            }

            // Redirect to login page on success
            window.location.href = result.redirect || '/login';
        } catch (err) {
            errorFields.general.textContent = 'Network error. Please check your connection.';
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Register';
        }
    });
});