// Fonction d'affichage des popups Toast (Succès & Erreur)
function showPopup(message, type = 'success') {
    let container = document.getElementById('popup-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'popup-container';
        document.body.appendChild(container);
    }

    const isSuccess = type === 'success';
    const popup = document.createElement('div');
    popup.className = `popup-toast ${type}`;

    const iconSvg = isSuccess 
        ? `<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>`
        : `<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>`;

    popup.innerHTML = `
        <div class="popup-icon">${iconSvg}</div>
        <div class="popup-message">${message}</div>
        <button type="button" class="popup-close" onclick="this.parentElement.remove()">&times;</button>
    `;

    container.appendChild(popup);

    requestAnimationFrame(() => {
        popup.classList.add('show');
    });

    setTimeout(() => {
        popup.classList.remove('show');
        setTimeout(() => popup.remove(), 300);
    }, 4000);
}

document.addEventListener('DOMContentLoaded', function() {
    // 1. Gestion de la sélection du fichier
    const fileInput = document.getElementById('docFile');
    if (fileInput) {
        fileInput.addEventListener('change', function(e) {
            const file = this.files[0];
            const fileNameSpan = document.querySelector('.file-name');
            const fileSizeSpan = document.querySelector('.file-size');

            if (file) {
                if (fileNameSpan) fileNameSpan.textContent = file.name;
                const sizeInMB = (file.size / (1024 * 1024)).toFixed(2);
                if (fileSizeSpan) fileSizeSpan.textContent = `(${sizeInMB} MB)`;

                if (file.size > 10 * 1024 * 1024) {
                    showPopup('Le fichier est trop volumineux. Taille maximum: 10MB', 'error');
                    this.value = '';
                    if (fileNameSpan) fileNameSpan.textContent = 'Aucun fichier sélectionné';
                    if (fileSizeSpan) fileSizeSpan.textContent = '';
                }
            } else {
                if (fileNameSpan) fileNameSpan.textContent = 'Aucun fichier sélectionné';
                if (fileSizeSpan) fileSizeSpan.textContent = '';
            }
        });
    }

    // 2. Fonctions pour la modale
    window.openAddDocument = function() {
        const modal = document.getElementById('addDocModal');
        if (modal) {
            modal.classList.add('active');
            const form = document.getElementById('addDocForm');
            if (form) form.reset();
            const fileNameSpan = document.querySelector('.file-name');
            const fileSizeSpan = document.querySelector('.file-size');
            if (fileNameSpan) fileNameSpan.textContent = 'Aucun fichier sélectionné';
            if (fileSizeSpan) fileSizeSpan.textContent = '';
        }
    };

    window.closeAddDocument = function() {
        const modal = document.getElementById('addDocModal');
        if (modal) {
            modal.classList.remove('active');
        }
    };

    // Fermeture de la modale en cliquant à l'extérieur
    const modal = document.getElementById('addDocModal');
    if (modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                closeAddDocument();
            }
        });
    }

    // 3. Soumission du formulaire via AJAX
    const form = document.getElementById('addDocForm');
    if (form) {
        form.addEventListener('submit', async function(e) {
            e.preventDefault();

            const submitBtn = document.getElementById('submitDocBtn');
            if (!submitBtn) return;

            const originalText = submitBtn.innerHTML;
            
            const fileInput = document.getElementById('docFile');
            const file = fileInput ? fileInput.files[0] : null;
            const titre = document.getElementById('docTitre');
            // Récupère le champ année (docAnnee ou docType)
            const anneeInput = document.getElementById('docAnnee') || document.getElementById('docType');

            // Validations côté client avec Popups
            if (!file) {
                showPopup('Veuillez sélectionner un fichier', 'error');
                return;
            }

            if (file.size > 10 * 1024 * 1024) {
                showPopup('Le fichier est trop volumineux (max 10MB)', 'error');
                return;
            }

            if (!titre || !titre.value.trim()) {
                showPopup('Veuillez saisir un titre', 'error');
                return;
            }

            if (!anneeInput || !anneeInput.value) {
                showPopup('Veuillez sélectionner une année', 'error');
                return;
            }

            // Désactivation du bouton pendant l'envoi
            submitBtn.disabled = true;
            submitBtn.innerHTML = 'Envoi en cours...';

            const formData = new FormData();
            formData.append('titre', titre.value.trim());
            formData.append('annee_id', anneeInput.value);
            formData.append('file', file);

            try {
                const response = await fetch('../api/upload.php', {
                    method: 'POST',
                    body: formData
                });

                if (!response.ok) {
                    const text = await response.text();
                    console.error('Réponse non-OK du serveur:', text);
                    throw new Error(`Erreur serveur (${response.status})`);
                }

                const contentType = response.headers.get('content-type');
                if (!contentType || !contentType.includes('application/json')) {
                    const text = await response.text();
                    console.error('Réponse non-JSON:', text);
                    throw new Error('Le serveur a retourné une réponse non-JSON');
                }

                const result = await response.json();

                if (result.success) {
                    showPopup(result.message || 'Document ajouté avec succès !', 'success');
                    closeAddDocument();
                    
                    // Recharge la page après 1.2s pour voir le popup avant rafraîchissement
                    setTimeout(() => {
                        location.reload();
                    }, 1200);
                } else {
                    showPopup(result.message || 'Erreur inconnue lors de l\'enregistrement', 'error');
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalText;
                }
            } catch (error) {
                console.error('Erreur détaillée:', error);
                showPopup('Erreur technique: ' + error.message, 'error');
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            }
        });
    }
});