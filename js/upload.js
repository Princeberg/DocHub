document.addEventListener('DOMContentLoaded', function() {
    // Gestion du fichier
    const fileInput = document.getElementById('docFile');
    if (fileInput) {
        fileInput.addEventListener('change', function(e) {
            const file = this.files[0];
            const fileNameSpan = document.querySelector('.file-name');
            const fileSizeSpan = document.querySelector('.file-size');
            
            if (file) {
                fileNameSpan.textContent = file.name;
                const sizeInMB = (file.size / (1024 * 1024)).toFixed(2);
                fileSizeSpan.textContent = `(${sizeInMB} MB)`;

                if (file.size > 10 * 1024 * 1024) {
                    alert('Le fichier est trop volumineux. Taille maximum: 10MB');
                    this.value = '';
                    fileNameSpan.textContent = 'Aucun fichier sélectionné';
                    fileSizeSpan.textContent = '';
                }
            } else {
                fileNameSpan.textContent = 'Aucun fichier sélectionné';
                fileSizeSpan.textContent = '';
            }
        });
    }

    // Fonctions pour la modale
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

    // Soumission du formulaire
    const form = document.getElementById('addDocForm');
    if (form) {
        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const submitBtn = document.getElementById('submitDocBtn');
            if (!submitBtn) return;
            
            const originalText = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.innerHTML = 'Envoi en cours...';
            
            const formData = new FormData();
            const fileInput = document.getElementById('docFile');
            const file = fileInput ? fileInput.files[0] : null;
            const titre = document.getElementById('docTitre');
            const type_id = document.getElementById('docType');
            
            if (!file) {
                alert('Veuillez sélectionner un fichier');
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
                return;
            }
            
            if (file.size > 10 * 1024 * 1024) {
                alert('Le fichier est trop volumineux (max 10MB)');
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
                return;
            }
            
            if (!titre || !titre.value.trim()) {
                alert('Veuillez saisir un titre');
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
                return;
            }
            
            if (!type_id || !type_id.value) {
                alert('Veuillez sélectionner un type');
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
                return;
            }
            
            formData.append('titre', titre.value.trim());
            formData.append('type_id', type_id.value);
            formData.append('file', file);
            
            try {
                const response = await fetch('../api/upload.php', {
                    method: 'POST',
                    body: formData
                });
                if (!response.ok) {
                    const text = await response.text();
                    console.error('Réponse non-JSON:', text);
                    throw new Error(`Erreur serveur (${response.status}): ${text.substring(0, 100)}`);
                }
                const contentType = response.headers.get('content-type');
                if (!contentType || !contentType.includes('application/json')) {
                    const text = await response.text();
                    console.error('Réponse non-JSON:', text);
                    throw new Error('Le serveur a retourné une réponse non-JSON');
                }

                const result = await response.json();
                
                if (result.success) {
                    alert('Document ajouté avec succès !');
                    closeAddDocument();
                    location.reload();
                } else {
                    alert('Erreur: ' + (result.message || 'Erreur inconnue'));
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalText;
                }
            } catch (error) {
                console.error('Erreur détaillée:', error);
                alert('Erreur technique: ' + error.message);
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            }
        });
    }
});