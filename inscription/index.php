<?php
/* ============================================================
   inscription/index.php — Faucon · Liste des inscriptions
   ============================================================ */

error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require_once __DIR__ . '/../connect.php';

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

try {
    $stmt = $db->query("SELECT 
                            i.id,
                            i.date,
                            i.montant,
                            e.nom AS nom_etudiant,
                            e.prenom AS prenom_etudiant,
                            f.code AS filiere_code,
                            f.nom AS filiere_nom,
                            ec.intitule AS ecole_nom
                        FROM inscription i
                        JOIN etudiant e ON i.id_etudiant = e.id
                        JOIN filieres f ON i.id_filiere = f.id
                        JOIN ecoles ec ON i.id_ecole = ec.idecole
                        ORDER BY i.date DESC");
    $inscriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $inscriptions = [];
    $flash = ['type' => 'error', 'msg' => "Erreur de chargement : " . $e->getMessage()];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscriptions — Faucon</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="../css/shared.css">
    <link rel="stylesheet" href="../css/index.css">
</head>
<body>

<div class="page-wrap">

    <!-- ── Barre supérieure ── -->
    <div class="topbar">
        <div class="topbar-left">
            <h1>Gestion des inscriptions</h1>
            <p>Consultez, modifiez ou supprimez les inscriptions enregistrées.</p>
        </div>
        <a href="create.php" class="btn-add">
            <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
                <line x1="8" y1="2" x2="8" y2="14"/>
                <line x1="2" y1="8" x2="14" y2="8"/>
            </svg>
            Nouvelle inscription
        </a>
    </div>

    <!-- ── Message flash (session) ── -->
    <?php if ($flash): ?>
    <div class="msg msg-<?php echo $flash['type']; ?>" id="flashMsg">
        <span class="msg-icon"><?php echo $flash['type'] === 'success' ? '✅' : '⚠️'; ?></span>
        <span class="msg-text"><?php echo $flash['msg']; ?></span>
        <span class="msg-close" onclick="this.parentElement.remove()">×</span>
    </div>
    <?php endif; ?>

    <!-- ── Card principale ── -->
    <div class="card">

        <!-- Barre de recherche -->
        <div class="card-search">
            <div class="search-wrap">
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <circle cx="6.5" cy="6.5" r="4"/>
                    <line x1="10" y1="10" x2="14" y2="14"/>
                </svg>
                <input type="text"
                       class="search-input"
                       id="searchInput"
                       placeholder="Rechercher par étudiant, filière ou école…"
                       oninput="filterTable()">
            </div>
            <span class="count-pill" id="countPill">
                <?php echo count($inscriptions); ?> inscription<?php echo count($inscriptions) !== 1 ? 's' : ''; ?>
            </span>
        </div>

        <!-- Tableau -->
        <div class="table-wrap">
            <?php if (empty($inscriptions)): ?>
            <div class="empty-state">
                <div class="empty-icon">📝</div>
                <h3>Aucune inscription enregistrée</h3>
                <p>Commencez par créer une nouvelle inscription en cliquant sur le bouton ci-dessus.</p>
            </div>
            <?php else: ?>
            <table id="inscriptionTable">
                <thead>
                    <tr>
                        <th>Étudiant</th>
                        <th>Filière</th>
                        <th>École</th>
                        <th>Date</th>
                        <th>Montant</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($inscriptions as $i): ?>
                    <tr data-search="<?php echo strtolower(htmlspecialchars($i['nom_etudiant'] . ' ' . $i['prenom_etudiant'] . ' ' . $i['filiere_code'] . ' ' . $i['ecole_nom'])); ?>">
                        <td>
                            <strong><?php echo htmlspecialchars($i['prenom_etudiant'] . ' ' . $i['nom_etudiant']); ?></strong>
                        </td>
                        <td>
                            <span class="code-tag"><?php echo htmlspecialchars($i['filiere_code']); ?></span>
                            <span><?php echo htmlspecialchars($i['filiere_nom']); ?></span>
                        </td>
                        <td><?php echo htmlspecialchars($i['ecole_nom']); ?></td>
                        <td><?php echo date('d/m/Y', strtotime($i['date'])); ?></td>
                        <td><strong><?php echo number_format($i['montant'], 2, ',', ' '); ?> FCFA</strong></td>
                        <td>
                            <div class="row-actions">
                                <a href="edit.php?id=<?php echo (int)$i['id']; ?>" class="btn-icon btn-edit">
                                    <svg width="13" height="13" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M11 2l3 3-9 9H2v-3L11 2z"/>
                                    </svg>
                                    Modifier
                                </a>
                                <button class="btn-icon btn-delete"
                                    onclick="openModal(
                                        <?php echo (int)$i['id']; ?>,
                                        '<?php echo addslashes(htmlspecialchars($i['prenom_etudiant'] . ' ' . $i['nom_etudiant'])); ?>',
                                        '<?php echo addslashes(htmlspecialchars($i['filiere_code'])); ?>'
                                    )">
                                    <svg width="13" height="13" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="2 4 14 4"/>
                                        <path d="M5 4V2h6v2M6 7v5M10 7v5"/>
                                        <path d="M3 4l1 10h8l1-10"/>
                                    </svg>
                                    Supprimer
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>

        <?php if (!empty($inscriptions)): ?>
        <div class="card-foot" id="tableFooter">
            Affichage de <strong><?php echo count($inscriptions); ?></strong>
            inscription<?php echo count($inscriptions) !== 1 ? 's' : ''; ?>
        </div>
        <?php endif; ?>

    </div><!-- /card -->
</div><!-- /page-wrap -->

<!-- ── Modale de confirmation suppression ── -->
<div class="modal-overlay" id="deleteModal">
    <div class="modal">
        <h2>Supprimer l'inscription ?</h2>
        <p>
            Vous êtes sur le point de supprimer l'inscription de
            <strong id="modalNom"></strong>
            (<span id="modalFiliere" style="font-family:'JetBrains Mono',monospace;font-size:12px;background:#ede9fe;color:#5b4ef8;padding:2px 8px;border-radius:5px;"></span>).
            Cette action est <strong>irréversible</strong>.
        </p>
        <div class="modal-actions">
            <button class="btn btn-cancel-modal" onclick="closeModal()">Annuler</button>
            <form id="deleteForm" method="POST" action="delete.php" style="flex:1;display:flex;">
                <input type="hidden" name="id" id="deleteId">
                <button type="submit" name="supprimer" class="btn btn-confirm-del" style="width:100%">
                    Oui, supprimer
                </button>
            </form>
        </div>
    </div>
</div>

<script>
/* ── Modale de confirmation suppression ─────── */
function openModal(id, nom, filiere) {
    document.getElementById('deleteId').value = id;
    document.getElementById('modalNom').textContent = nom;
    document.getElementById('modalFiliere').textContent = filiere;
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
    const rows = document.querySelectorAll('#inscriptionTable tbody tr');
    let visible = 0;

    rows.forEach(function (row) {
        const match = !q || row.dataset.search.includes(q);
        row.style.display = match ? '' : 'none';
        if (match) visible++;
    });

    // Mise à jour du compteur
    document.getElementById('countPill').textContent =
        visible + ' inscription' + (visible !== 1 ? 's' : '');

    const footer = document.getElementById('tableFooter');
    if (footer) {
        footer.innerHTML = q
            ? '<strong>' + visible + '</strong> résultat' + (visible !== 1 ? 's' : '') + ' pour « ' + q + ' »'
            : 'Affichage de <strong>' + visible + '</strong> inscription' + (visible !== 1 ? 's' : '');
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
</script>
</body>
</html>
