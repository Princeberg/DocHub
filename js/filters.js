// filters.js
document.addEventListener('DOMContentLoaded', function() {
    const typeFilter = document.getElementById('typeFilter');
    const filterForm = document.getElementById('filterForm');

    // Soumettre le formulaire automatiquement lors du changement de type
    if (typeFilter && filterForm) {
        typeFilter.addEventListener('change', function() {
            filterForm.submit();
        });
    }

    // Gérer le bouton de réinitialisation
    const resetButton = document.querySelector('.button-outline');
    if (resetButton) {
        resetButton.addEventListener('click', function(e) {
            e.preventDefault();
            // Réinitialiser les champs du formulaire
            const searchInput = document.getElementById('searchInput');
            const typeSelect = document.getElementById('typeFilter');
            
            if (searchInput) searchInput.value = '';
            if (typeSelect) typeSelect.value = '';
            
            // Soumettre le formulaire vide
            if (filterForm) filterForm.submit();
        });
    }
});

function performSearch() {
    const form = document.getElementById('filterForm');
    if (form) form.submit();
}