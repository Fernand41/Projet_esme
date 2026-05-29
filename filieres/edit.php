<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require_once __DIR__ . '/../connect.php';

$form_error = '';

// Vérifier l'id en GET
$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: index.php');
    exit;
}

// Charger la filière existante
try {
    $stmt = $db->prepare("SELECT * FROM filieres WHERE id = :id");
    $stmt->execute(['id' => $id]);
    $filiere = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $filiere = null;
}

if (!$filiere) {
    $_SESSION['flash'] = ['type' => 'error', 'msg' => "Filière introuvable."];
    header('Location: index.php');
    exit;
}

$code_value = htmlspecialchars($filiere['code']);
$nom_value  = htmlspecialchars($filiere['nom']);

// Traitement de la modification
if (isset($_POST['modifier'])) {
    $code = trim($_POST['code'] ?? '');
    $nom  = trim($_POST['nom']  ?? '');

    $code_value = htmlspecialchars($code);
    $nom_value  = htmlspecialchars($nom);

    $errors = [];

    if (empty($code)) {
        $errors[] = "Le code de la filière est obligatoire.";
    } elseif (strlen($code) > 10) {
        $errors[] = "Le code ne peut pas dépasser 10 caractères.";
    }

    if (empty($nom)) {
        $errors[] = "Le nom de la filière est obligatoire.";
    } elseif (strlen($nom) > 50) {
        $errors[] = "Le nom ne peut pas dépasser 50 caractères.";
    }

    if (empty($errors)) {
        try {
            // Vérifier que le code n'est pas déjà utilisé par une AUTRE filière
            $check = $db->prepare("SELECT COUNT(*) FROM filieres WHERE code = :code AND id != :id");
            $check->execute(['code' => $code, 'id' => $id]);
            $codeExists = $check->fetchColumn();

            if ($codeExists) {
                $form_error = "Ce code <strong>\"$code\"</strong> est déjà utilisé par une autre filière.";
            } else {
                $upd = $db->prepare("UPDATE filieres SET code = :code, nom = :nom WHERE id = :id");
                $upd->execute(['code' => $code, 'nom' => $nom, 'id' => $id]);

                $_SESSION['flash'] = [
                    'type' => 'success',
                    'msg'  => "La filière <strong>\"$nom\"</strong> a été mise à jour avec succès !"
                ];
                header('Location: index.php');
                exit;
            }
        } catch (PDOException $e) {
            $form_error = "Erreur lors de la mise à jour : " . $e->getMessage();
        }
    } else {
        $form_error = implode("<br>", $errors);
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier la filière — Faucon</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="../css/shared.css">
    <link rel="stylesheet" href="../css/form.css">
</head>
<body>

<div class="card">

    <!-- ── En-tête ── -->
    <div class="card-head">
        <a href="index.php" class="back-link">
            <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="10 4 6 8 10 12"/>
            </svg>
            Retour à la liste
        </a>
        <h1>Modifier la filière</h1>
        <p>Mettez à jour les informations de cette filière.</p>
        <div class="current-info">
            <span class="tag"><?php echo htmlspecialchars($filiere['code']); ?></span>
            <span><?php echo htmlspecialchars($filiere['nom']); ?></span>
        </div>
    </div>

    <!-- ── Corps ── -->
    <div class="card-body">
        <form method="POST" action="" id="editForm" novalidate>

            <!-- Code -->
            <div class="field">
                <div class="field-label">
                    Code <span class="req">*</span>
                    <span class="hint">— 10 caractères max</span>
                </div>
                <div class="field-input-wrap">
                    <span class="mono-tag">CODE</span>
                    <input type="text"
                           id="code"
                           name="code"
                           class="has-tag"
                           maxlength="10"
                           placeholder="ex : INFO, GES, BTP…"
                           value="<?php echo $code_value; ?>"
                           autocomplete="off"
                           spellcheck="false">
                </div>
                <div class="field-meta">
                    <span>Majuscules, sans espaces</span>
                    <span class="counter" id="codeCounter">0 / 10</span>
                </div>
            </div>

            <!-- Nom -->
            <div class="field">
                <div class="field-label">
                    Nom complet <span class="req">*</span>
                    <span class="hint">— 50 caractères max</span>
                </div>
                <div class="field-input-wrap">
                    <input type="text"
                           id="nom"
                           name="nom"
                           maxlength="50"
                           placeholder="ex : Informatique, Gestion des entreprises…"
                           value="<?php echo $nom_value; ?>">
                </div>
                <div class="field-meta">
                    <span>Nom officiel de la filière</span>
                    <span class="counter" id="nomCounter">0 / 50</span>
                </div>
            </div>

            <div class="divider"></div>

            <!-- Message d'erreur -->
            <?php if ($form_error): ?>
            <div class="msg msg-error" id="feedbackMsg">
                <span class="msg-icon">⚠️</span>
                <span class="msg-text"><?php echo $form_error; ?></span>
                <span class="msg-close" onclick="this.parentElement.remove()">×</span>
            </div>
            <?php endif; ?>

            <!-- Actions -->
            <div class="actions">
                <a href="index.php" class="btn btn-cancel">Annuler</a>
                <button type="submit" name="modifier" class="btn btn-save">
                    <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M11 2l3 3-9 9H2v-3L11 2z"/>
                    </svg>
                    Enregistrer les modifications
                </button>
            </div>

        </form>
    </div>
</div>

<script src="../js/form.js"></script>
</body>
</html>