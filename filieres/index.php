<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require_once __DIR__ . '/../connect.php';

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

try {
    $stmt     = $db->query("SELECT * FROM filieres ORDER BY code ASC");
    $filieres = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $filieres = [];
    $flash    = ['type' => 'error', 'msg' => "Erreur de chargement : " . $e->getMessage()];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Filières — Faucon</title>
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
           
            <h1>Gestion des filières</h1>
            <p>Consultez, modifiez ou supprimez les filières enregistrées.</p>
        </div>
        <a href="create.php" class="btn-add">
            <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
                <line x1="8" y1="2" x2="8" y2="14"/>
                <line x1="2" y1="8" x2="14" y2="8"/>
            </svg>
            Nouvelle filière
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
                       placeholder="Rechercher par code ou nom…"
                       oninput="filterTable()">
            </div>
            <span class="count-pill" id="countPill">
                <?php echo count($filieres); ?> filière<?php echo count($filieres) !== 1 ? 's' : ''; ?>
            </span>
        </div>

        <!-- Tableau -->
        <div class="table-wrap">
            <?php if (empty($filieres)): ?>
            <div class="empty-state">
                <div class="empty-icon">🗂️</div>
                <h3>Aucune filière enregistrée</h3>
                <p>Commencez par créer une nouvelle filière en cliquant sur le bouton ci-dessus.</p>
            </div>
            <?php else: ?>
            <table id="filiereTable">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Nom de la filière</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($filieres as $f): ?>
                    <tr data-search="<?php echo strtolower(htmlspecialchars($f['code'] . ' ' . $f['nom'])); ?>">
                        <td>
                            <span class="code-tag"><?php echo htmlspecialchars($f['code']); ?></span>
                        </td>
                        <td class="nom-cell"><?php echo htmlspecialchars($f['nom']); ?></td>
                        <td>
                            <div class="row-actions">
                                <a href="edit.php?id=<?php echo (int)$f['id']; ?>" class="btn-icon btn-edit">
                                    <svg width="13" height="13" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M11 2l3 3-9 9H2v-3L11 2z"/>
                                    </svg>
                                    Modifier
                                </a>
                                <button class="btn-icon btn-delete"
                                    onclick="openModal(
                                        <?php echo (int)$f['id']; ?>,
                                        '<?php echo addslashes(htmlspecialchars($f['nom'])); ?>',
                                        '<?php echo addslashes(htmlspecialchars($f['code'])); ?>'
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

        <?php if (!empty($filieres)): ?>
        <div class="card-foot" id="tableFooter">
            Affichage de <strong><?php echo count($filieres); ?></strong>
            filière<?php echo count($filieres) !== 1 ? 's' : ''; ?>
        </div>
        <?php endif; ?>

    </div><!-- /card -->
</div><!-- /page-wrap -->

<!-- ── Modale de confirmation suppression ── -->
<div class="modal-overlay" id="deleteModal">
    <div class="modal">
        <h2>Supprimer la filière ?</h2>
        <p>
            Vous êtes sur le point de supprimer la filière
            <strong id="modalNom"></strong>
            <span id="modalCode" style="font-family:'JetBrains Mono',monospace;font-size:12px;background:#ede9fe;color:#5b4ef8;padding:2px 8px;border-radius:5px;"></span>.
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
</body>
</html>