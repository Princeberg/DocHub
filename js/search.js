// search.js
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('searchInput');
    const filterForm = document.getElementById('filterForm');
    let searchTimeout = null;

    // Recherche avec debounce (optionnel - soumission automatique après délai)
    if (searchInput && filterForm) {
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            // Décommenter les lignes ci-dessous pour une recherche automatique
            // searchTimeout = setTimeout(function() {
            //     filterForm.submit();
            // }, 500);
        });

        // Recherche avec la touche Enter
        searchInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                if (filterForm) filterForm.submit();
            }
        });
    }
});

// Fonction pour la recherche avec paramètres (utile pour les liens de pagination)
function searchDocuments(searchTerm, typeId) {
    const form = document.getElementById('filterForm');
    if (form) {
        const searchInput = document.getElementById('searchInput');
        const typeSelect = document.getElementById('typeFilter');
        
        if (searchInput) searchInput.value = searchTerm || '';
        if (typeSelect) typeSelect.value = typeId || '';
        
        form.submit();
    }
}

// Fonction pour nettoyer la recherche
function clearSearch() {
    const form = document.getElementById('filterForm');
    if (form) {
        const searchInput = document.getElementById('searchInput');
        const typeSelect = document.getElementById('typeFilter');
        
        if (searchInput) searchInput.value = '';
        if (typeSelect) typeSelect.value = '';
        
        form.submit();
    }
}