<?php
/* ============================================================
   enseignants/index.php — Faucon · Liste des enseignants
   ============================================================ */

error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require_once __DIR__ . '/../connect.php';

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

try {
    $stmt        = $db->query("SELECT * FROM enseignants ORDER BY nom ASC, prenom ASC");
    $enseignants = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $enseignants = [];
    $flash = ['type' => 'error', 'msg' => "Erreur de chargement : " . $e->getMessage()];
}

$grade_badge = [
    'Master' => '#5b4ef8',
    'MA'     => '#0ea5e9',
    'MC'     => '#10b981',
    'PT'     => '#f59e0b',
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enseignants — Faucon</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="../css/shared.css">
    <link rel="stylesheet" href="../css/index.css">
    <style>
        .avatar {
            width: 38px; height: 38px; border-radius: 50%;
            object-fit: cover; border: 2px solid var(--border);
            flex-shrink: 0;
        }
        .avatar-placeholder {
            width: 38px; height: 38px; border-radius: 50%;
            background: var(--accent-light, #ede9fe);
            display: flex; align-items: center; justify-content: center;
            font-size: 14px; font-weight: 700; color: var(--accent);
            flex-shrink: 0; border: 2px solid var(--border);
        }
        .td-identity { display: flex; align-items: center; gap: 10px; }
        .grade-badge {
            display: inline-block; padding: 2px 9px; border-radius: 12px;
            font-size: 11px; font-weight: 700; color: #fff; white-space: nowrap;
        }

    </style>
</head>
<body>

<div class="page-wrap">

    <!-- Barre supérieure -->
    <div class="topbar">
        <div class="topbar-left">
            <h1>Gestion des enseignants</h1>
            <p>Consultez, modifiez ou supprimez les enseignants enregistrés.</p>
        </div>
        <a href="create.php" class="btn-add">
            <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
                <line x1="8" y1="2" x2="8" y2="14"/>
                <line x1="2" y1="8" x2="14" y2="8"/>
            </svg>
            Nouvel enseignant
        </a>
    </div>

    <!-- Message flash -->
    <?php if ($flash): ?>
    <div class="msg msg-<?php echo $flash['type']; ?>" id="flashMsg">
        <span class="msg-icon"><?php echo $flash['type'] === 'success' ? '✅' : '⚠️'; ?></span>
        <span class="msg-text"><?php echo $flash['msg']; ?></span>
        <span class="msg-close" onclick="this.parentElement.remove()">×</span>
    </div>
    <?php endif; ?>

    <!-- Card principale -->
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
                       placeholder="Rechercher par nom, prénom, grade ou spécialité…"
                       oninput="filterTable()">
            </div>
            <span class="count-pill" id="countPill">
                <?php echo count($enseignants); ?> enseignant<?php echo count($enseignants) !== 1 ? 's' : ''; ?>
            </span>
        </div>

        <!-- Tableau -->
        <div class="table-wrap">
            <?php if (empty($enseignants)): ?>
            <div class="empty-state">
                <div class="empty-icon">👨‍🏫</div>
                <h3>Aucun enseignant enregistré</h3>
                <p>Commencez par créer un nouvel enseignant en cliquant sur le bouton ci-dessus.</p>
            </div>
            <?php else: ?>
            <table id="enseignantTable">
                <thead>
                    <tr>
                        <th>Photo</th>
                        <th>Nom complet</th>
                        <th>Sexe</th>
                        <th>Grade</th>
                        <th>Diplôme</th>
                        <th>Spécialité</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($enseignants as $e): ?>
                    <?php
                        $initials = strtoupper(mb_substr($e['prenom'], 0, 1) . mb_substr($e['nom'], 0, 1));
                        $badge_color = $grade_badge[$e['grade']] ?? '#888';
                        $search_str  = strtolower($e['nom'] . ' ' . $e['prenom'] . ' ' . $e['grade'] . ' ' . $e['specialite']);
                    ?>
                    <tr data-search="<?php echo htmlspecialchars($search_str); ?>">
                        <td>
                            <?php if (!empty($e['photo']) && file_exists(__DIR__ . '/../' . $e['photo'])): ?>
                                <img class="avatar"
                                     src="../<?php echo htmlspecialchars($e['photo']); ?>"
                                     alt="Photo de <?php echo htmlspecialchars($e['prenom']); ?>">
                            <?php else: ?>
                                <div class="avatar-placeholder"><?php echo $initials; ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="td-identity">
                            <div>
                                <strong><?php echo htmlspecialchars($e['nom']); ?></strong>
                                <span style="display:block;font-size:12px;color:var(--ink-muted);"><?php echo htmlspecialchars($e['prenom']); ?></span>
                            </div>
                        </td>
                        <td>
                            <span><?php echo $e['sexe'] === 'M' ? 'Masculin' : 'Féminin'; ?></span>
                        </td>
                        <td>
                            <span class="grade-badge" style="background:<?php echo $badge_color; ?>">
                                <?php echo htmlspecialchars($e['grade']); ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($e['diplome']); ?></td>
                        <td><?php echo htmlspecialchars($e['specialite']); ?></td>
                        <td>
                            <div class="row-actions">
                                <a href="edit.php?id=<?php echo (int)$e['idens']; ?>" class="btn-icon btn-edit">
                                    <svg width="13" height="13" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M11 2l3 3-9 9H2v-3L11 2z"/>
                                    </svg>
                                    Modifier
                                </a>
                                <button class="btn-icon btn-delete" onclick="openModal(<?php echo (int)$e['idens']; ?>, <?php echo json_encode($e['prenom'] . ' ' . $e['nom']); ?>)">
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

        <?php if (!empty($enseignants)): ?>
        <div class="card-foot" id="tableFooter">
            Affichage de <strong><?php echo count($enseignants); ?></strong>
            enseignant<?php echo count($enseignants) !== 1 ? 's' : ''; ?>
        </div>
        <?php endif; ?>

    </div><!-- /card -->
</div><!-- /page-wrap -->

<!-- Modale de confirmation suppression -->
<div class="modal-overlay" id="deleteModal">
    <div class="modal">
        <h2>Supprimer l'enseignant ?</h2>
        <p>
            Vous êtes sur le point de supprimer l'enseignant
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
function openModal(id, nom) {
    document.getElementById('deleteId').value = id;
    document.getElementById('modalNom').textContent = nom;
    document.getElementById('deleteModal').classList.add('active');
}
function closeModal() {
    document.getElementById('deleteModal').classList.remove('active');
}
</script>
</body>
    </html>