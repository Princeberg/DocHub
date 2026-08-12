
    function openAddUser() { document.getElementById('addUserModal').classList.add('active'); }
    function closeAddUser() { 
        document.getElementById('addUserModal').classList.remove('active');
        document.getElementById('addUserForm').reset();
    }
    function openAddDocument() { document.getElementById('addDocModal').classList.add('active'); }
    function closeAddDocument() {
        document.getElementById('addDocModal').classList.remove('active');
        document.getElementById('addDocForm').reset();
    }

    // File upload display
    document.getElementById('docFile').addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) document.querySelector('.file-name').textContent = file.name;
    });

    // Close on overlay click
    document.querySelectorAll('.modal-overlay').forEach(el => {
        el.addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.remove('active');
                this.querySelector('form')?.reset();
            }
        });
    });

    // Submit user
    document.getElementById('addUserForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        const btn = document.getElementById('submitUserBtn');
        btn.textContent = 'Création...';
        btn.disabled = true;
        try {
            const res = await fetch('../api/admin/create_user.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    lastname: document.getElementById('userLastName').value.trim(),
                    firstname: document.getElementById('userFirstName').value.trim(),
                    email: document.getElementById('userEmail').value.trim(),
                    role_id: document.getElementById('userRole').value,
                    password: document.getElementById('userPassword').value
                })
            });
            const data = await res.json();
            if (data.success) {
                alert('Compte créé avec succès !');
                closeAddUser();
                location.reload();
            } else {
                alert(data.message || 'Erreur');
            }
        } catch(err) {
            alert('Erreur réseau');
        }
        btn.textContent = 'Créer le compte';
        btn.disabled = false;
    });

    // Submit document
    document.getElementById('addDocForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        const btn = document.getElementById('submitDocBtn');
        btn.textContent = 'Ajout...';
        btn.disabled = true;
        const formData = new FormData();
        formData.append('titre', document.getElementById('docTitre').value.trim());
        formData.append('type_id', document.getElementById('docType').value);
        formData.append('file', document.getElementById('docFile').files[0]);
        try {
            const res = await fetch('../api/admin/create_document.php', {
                method: 'POST',
                body: formData
            });
            const data = await res.json();
            if (data.success) {
                alert('Document ajouté !');
                closeAddDocument();
                location.reload();
            } else {
                alert(data.message || 'Erreur');
            }
        } catch(err) {
            alert('Erreur réseau');
        }
        btn.textContent = 'Ajouter';
        btn.disabled = false;
    });

    function editUser(id) { window.location.href = 'admin_edit_user.php?id=' + id; }
    function deleteUser(id) {
        if (confirm('Supprimer cet utilisateur ?')) {
            fetch('../api/admin/delete_user.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({id: id})
            }).then(r => r.json()).then(d => {
                if (d.success) { alert('Supprimé'); location.reload(); }
                else alert(d.message || 'Erreur');
            }).catch(() => alert('Erreur'));
        }
    }
    function editType(id) { window.location.href = 'admin_edit_type.php?id=' + id; }