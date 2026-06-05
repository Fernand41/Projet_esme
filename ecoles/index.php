<?php
/* ============================================================
   ecoles/index.php — Faucon · Liste des écoles
   ============================================================ */

error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require_once __DIR__ . '/../connect.php';

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

try {
    $stmt   = $db->query("SELECT * FROM ecoles ORDER BY intitule ASC");
    $ecoles = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $ecoles = [];
    $flash  = ['type' => 'error', 'msg' => "Erreur de chargement : " . $e->getMessage()];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Écoles — Faucon</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="../css/shared.css">
    <link rel="stylesheet" href="../css/index.css">
    <style>
        .logo-thumb {
            width: 40px;
            height: 40px;
            object-fit: contain;
            border-radius: 6px;
            border: 1px solid var(--border);
            background: #f7f6fd;
            padding: 3px;
        }
        .no-logo {
            width: 40px;
            height: 40px;
            background: var(--field-bg);
            border: 1px dashed var(--border);
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            color: var(--ink-muted);
        }
    </style>
</head>
<body>

<div class="page-wrap">

    <!-- ── Barre supérieure ── -->
    <div class="topbar">
        <div class="topbar-left">
            <h1>Gestion des écoles</h1>
            <p>Consultez, modifiez ou supprimez les écoles enregistrées.</p>
        </div>
        <a href="create.php" class="btn-add">
            <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
                <line x1="8" y1="2" x2="8" y2="14"/>
                <line x1="2" y1="8" x2="14" y2="8"/>
            </svg>
            Nouvelle école
        </a>
    </div>

    <!-- ── Message flash ── -->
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
                       placeholder="Rechercher par intitulé, adresse ou téléphone…"
                       oninput="filterTable()">
            </div>
            <span class="count-pill" id="countPill">
                <?php echo count($ecoles); ?> école<?php echo count($ecoles) !== 1 ? 's' : ''; ?>
            </span>
        </div>

        <!-- Tableau -->
        <div class="table-wrap">
            <?php if (empty($ecoles)): ?>
            <div class="empty-state">
                <div class="empty-icon">🏫</div>
                <h3>Aucune école enregistrée</h3>
                <p>Commencez par créer une nouvelle école en cliquant sur le bouton ci-dessus.</p>
            </div>
            <?php else: ?>
            <table id="ecoleTable">
                <thead>
                    <tr>
                        <th>Logo</th>
                        <th>Intitulé</th>
                        <th>Adresse</th>
                        <th>Téléphone</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ecoles as $e): ?>
                    <tr data-search="<?php echo strtolower(htmlspecialchars($e['intitule'] . ' ' . $e['adresse'] . ' ' . $e['telephone'])); ?>">
                        <td>
                            <?php if (!empty($e['logo']) && file_exists(__DIR__ . '/../images/ecoles/' . $e['logo'])): ?>
                                <img class="logo-thumb"
                                     src="../images/ecoles/<?php echo htmlspecialchars($e['logo']); ?>"
                                     alt="Logo <?php echo htmlspecialchars($e['intitule']); ?>">
                            <?php else: ?>
                                <div class="no-logo">🏫</div>
                            <?php endif; ?>
                        </td>
                        <td class="nom-cell"><strong><?php echo htmlspecialchars($e['intitule']); ?></strong></td>
                        <td><?php echo htmlspecialchars($e['adresse']); ?></td>
                        <td><span class="code-tag"><?php echo htmlspecialchars($e['telephone']); ?></span></td>
                        <td>
                            <div class="row-actions">
                                <a href="edit.php?id=<?php echo (int)$e['idecole']; ?>" class="btn-icon btn-edit">
                                    <svg width="13" height="13" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M11 2l3 3-9 9H2v-3L11 2z"/>
                                    </svg>
                                    Modifier
                                </a>
                                <button class="btn-icon btn-delete"
                                    onclick="openModal(
                                        <?php echo (int)$e['idecole']; ?>,
                                        '<?php echo addslashes(htmlspecialchars($e['intitule'])); ?>'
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

        <?php if (!empty($ecoles)): ?>
        <div class="card-foot" id="tableFooter">
            Affichage de <strong><?php echo count($ecoles); ?></strong>
            école<?php echo count($ecoles) !== 1 ? 's' : ''; ?>
        </div>
        <?php endif; ?>

    </div><!-- /card -->
</div><!-- /page-wrap -->

<!-- ── Modale de confirmation suppression ── -->
<div class="modal-overlay" id="deleteModal">
    <div class="modal">
        <h2>Supprimer l'école ?</h2>
        <p>
            Vous êtes sur le point de supprimer l'école
            <strong id="modalNom"></strong>.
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

<script src="../js/index.js"></script>
<script>
// Surcharge openModal pour le cas école (sans code)
function openModal(id, nom) {
    document.getElementById('deleteId').value  = id;
    document.getElementById('modalNom').textContent = nom;
    document.getElementById('deleteModal').classList.add('active');
}
</script>
</body>
</html>