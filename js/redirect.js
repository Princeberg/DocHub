function viewDocument(docId) {
    if (!docId) {
        console.error('ID du document manquant');
        return;
    }
    window.open(`../api/view.php?id=${docId}`, '_blank');
}

function downloadDocument(docId) {
    if (!docId) {
        console.error('ID du document manquant');
        return;
    }
    window.open(`../api/download.php?id=${docId}`, '_blank');
}