
/* ── Modale de confirmation suppression ─────── */
function openModal(id, nom, code) {
    document.getElementById('deleteId').value = id;
    document.getElementById('modalNom').textContent = nom;
    document.getElementById('modalCode').textContent = code;
    document.getElementById('deleteModal').classList.add('active');
}

function closeModal() {
    document.getElementById('deleteModal').classList.remove('active');
}

// Fermer en cliquant sur l'overlay
document.getElementById('deleteModal').addEventListener('click', function (e) {
    if (e.target === this) closeModal();
});

// Fermer avec Echap
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeModal();
});

/* ── Recherche en temps réel ─────────────────── */
function filterTable() {
    const q    = document.getElementById('searchInput').value.toLowerCase().trim();
    const rows = document.querySelectorAll('#filiereTable tbody tr');
    let visible = 0;

    rows.forEach(function (row) {
        const match = !q || row.dataset.search.includes(q);
        row.style.display = match ? '' : 'none';
        if (match) visible++;
    });

    // Mise à jour du compteur
    document.getElementById('countPill').textContent =
        visible + ' filière' + (visible !== 1 ? 's' : '');

    const footer = document.getElementById('tableFooter');
    if (footer) {
        footer.innerHTML = q
            ? '<strong>' + visible + '</strong> résultat' + (visible !== 1 ? 's' : '') + ' pour « ' + q + ' »'
            : 'Affichage de <strong>' + visible + '</strong> filière' + (visible !== 1 ? 's' : '');
    }
}

/* ── Auto-disparition du message flash ────────── */
(function () {
    var flash = document.getElementById('flashMsg');
    if (!flash) return;
    setTimeout(function () {
        flash.style.transition = 'opacity .5s';
        flash.style.opacity    = '0';
        setTimeout(function () { if (flash) flash.remove(); }, 500);
    }, 6000);
})();