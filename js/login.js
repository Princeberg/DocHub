(function() {
    'use strict';
    const form = document.getElementById('loginForm');
    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');
    const loginButton = document.getElementById('loginButton');
    const popupOverlay = document.getElementById('popupOverlay');
    const popupIcon = document.getElementById('popupIcon');
    const popupTitle = document.getElementById('popupTitle');
    const popupMessage = document.getElementById('popupMessage');
    const popupButton = document.getElementById('popupButton');

    let isSubmitting = false;
    const ICONS = {
        error: `
            <svg viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="10" />
                <path d="M12 8v5" />
                <path d="M12 16h.01" />
            </svg>
        `,
        success: `
            <svg viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="10" />
                <path d="M8 12l3 3 6-6" />
            </svg>
        `,
        info: `
            <svg viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="10" />
                <path d="M12 16v-4" />
                <path d="M12 8h.01" />
            </svg>
        `,
        warning: `
            <svg viewBox="0 0 24 24">
                <path d="M12 2L1 21h22L12 2z" />
                <path d="M12 9v4" />
                <path d="M12 17h.01" />
            </svg>
        `
    };

    /**
     * Affiche une popup
     */
    function showPopup(type, title, message) {
        if (type === 'error') {
            popupIcon.className = 'popup-icon error';
            popupIcon.innerHTML = ICONS.error;
            popupTitle.textContent = title || 'Erreur';
        } else if (type === 'success') {
            popupIcon.className = 'popup-icon success';
            popupIcon.innerHTML = ICONS.success;
            popupTitle.textContent = title || 'Succès';
        } else if (type === 'warning') {
            popupIcon.className = 'popup-icon warning';
            popupIcon.innerHTML = ICONS.warning;
            popupTitle.textContent = title || 'Attention';
        } else {
            popupIcon.className = 'popup-icon info';
            popupIcon.innerHTML = ICONS.info;
            popupTitle.textContent = title || 'Information';
        }

        popupMessage.textContent = message || 'Une erreur est survenue.';
        popupOverlay.classList.add('active');

        document.addEventListener('keydown', handleEscapeKey);
    }
    function closePopup() {
        popupOverlay.classList.remove('active');
        document.removeEventListener('keydown', handleEscapeKey);
        if (!isSubmitting) {
            emailInput.focus();
        }
    }

    function handleEscapeKey(e) {
        if (e.key === 'Escape') {
            closePopup();
        }
    }

    function clearFieldErrors() {
        emailInput.classList.remove('error');
        passwordInput.classList.remove('error');
    }

    function setFieldError(field) {
        field.classList.add('error');
        field.focus();
    }

    function validateForm() {
        clearFieldErrors();
        let isValid = true;

        const email = emailInput.value.trim();
        if (!email) {
            setFieldError(emailInput);
            showPopup('error', 'Champ requis', 'Veuillez saisir votre adresse email.');
            return false;
        }
        if (!isValidEmail(email)) {
            setFieldError(emailInput);
            showPopup('error', 'Email invalide', 'Veuillez saisir une adresse email valide.');
            return false;
        }

        const password = passwordInput.value;
        if (!password) {
            setFieldError(passwordInput);
            showPopup('error', 'Champ requis', 'Veuillez saisir votre mot de passe.');
            return false;
        }
        if (password.length < 6) {
            setFieldError(passwordInput);
            showPopup('error', 'Mot de passe trop court', 'Le mot de passe doit contenir au moins 6 caractères.');
            return false;
        }

        return true;
    }

    function isValidEmail(email) {
        const re = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
        return re.test(email);
    }

    async function submitLogin(email, password) {
        try {
            loginButton.disabled = true;
            loginButton.textContent = 'Connexion en cours...';
            isSubmitting = true;

            const response = await fetch('/api/login.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    email: email,
                    password: password
                })
            });

            if (!response.ok) {
                throw new Error('Erreur de communication avec le serveur');
            }

            const data = await response.json();

            if (data.success) {
                showPopup(
                    'success',
                    'Connexion réussie',
                    'Vous allez être redirigé vers votre espace.'
                );

                setTimeout(() => {
                    const redirect = data.redirect || 'dashboard.html';
                    window.location.href = redirect;
                }, 1500);

            } else {
                showPopup('error', 'Échec de la connexion', data.message || 'Identifiants incorrects.');
                
                loginButton.disabled = false;
                loginButton.innerHTML = `
                    Se connecter
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M5 12h13" />
                        <path d="M13 6l6 6-6 6" />
                    </svg>
                `;
                isSubmitting = false;
            }

        } catch (error) {
            console.error('Erreur:', error);
            showPopup(
                'error',
                'Erreur technique',
                'Impossible de se connecter au serveur. Veuillez réessayer plus tard.'
            );

            loginButton.disabled = false;
            loginButton.innerHTML = `
                Se connecter
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M5 12h13" />
                    <path d="M13 6l6 6-6 6" />
                </svg>
            `;
            isSubmitting = false;
        }
    }
    async function handleSubmit(e) {
        e.preventDefault();

        if (isSubmitting) {
            return;
        }

        if (!validateForm()) {
            return;
        }

        const email = emailInput.value.trim();
        const password = passwordInput.value;
        const rememberMe = document.getElementById('remember').checked;

        if (rememberMe) {
            localStorage.setItem('remember_email', email);
        } else {
            localStorage.removeItem('remember_email');
        }

        await submitLogin(email, password);
    }
    function handlePopupClose() {
        closePopup();
    }
    
    form.addEventListener('submit', handleSubmit);
    popupButton.addEventListener('click', handlePopupClose);

    popupOverlay.addEventListener('click', function(e) {
        if (e.target === this) {
            closePopup();
        }
    });

    emailInput.addEventListener('input', function() {
        this.classList.remove('error');
    });

    passwordInput.addEventListener('input', function() {
        this.classList.remove('error');
    });

    const savedEmail = localStorage.getItem('remember_email');
    if (savedEmail) {
        emailInput.value = savedEmail;
        document.getElementById('remember').checked = true;
    }

    emailInput.focus();

    console.log('DocumentHub - Formulaire de connexion chargé');
})();