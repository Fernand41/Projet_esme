<?php
/* ============================================================
   filieres/create.php — Faucon · Créer une filière
   ============================================================ */

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../php_errors.log');

session_start();
require_once __DIR__ . '/../connect.php';

// ── Variables de formulaire ──────────────────────────────────
$code_value  = '';
$nom_value   = '';
$form_error  = '';
$form_success = '';

// ── Traitement POST ──────────────────────────────────────────
if (isset($_POST['enregistrer'])) {

    $code = trim($_POST['code'] ?? '');
    $nom  = trim($_POST['nom']  ?? '');

    // Conservation des valeurs saisies
    $code_value = htmlspecialchars($code);
    $nom_value  = htmlspecialchars($nom);

    // Validation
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
            // Vérifier unicité du code
            $check = $db->prepare("SELECT COUNT(*) FROM filieres WHERE code = :code");
            $check->execute(['code' => $code]);

            if ($check->fetchColumn() > 0) {
                $form_error = "Le code <strong>\"$code\"</strong> existe déjà. Veuillez en choisir un autre.";
            } else {
                // Insertion
                $stmt = $db->prepare("INSERT INTO filieres (code, nom) VALUES (:code, :nom)");
                $stmt->execute(['code' => $code, 'nom' => $nom]);

                $form_success = "La filière <strong>\"$nom\"</strong> a été créée avec succès !";

                // Vider les champs
                $code_value = '';
                $nom_value  = '';
            }
        } catch (PDOException $e) {
            $form_error = "Erreur base de données : " . $e->getMessage();
        }
    } else {
        $form_error = implode('<br>', $errors);
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Créer une filière — Faucon</title>

    <!-- Feuille de style du formulaire -->
    <link rel="stylesheet" href="../css/create.css">
</head>
<body>

<div class="card">

    <!-- ── En-tête ─────────────────────────────────────────── -->
    <div class="card-head">
       
        <h1>Créer une filière</h1>
        <p>Renseignez le code et le nom pour ajouter une nouvelle filière.</p>
    </div>

    <!-- ── Corps ───────────────────────────────────────────── -->
    <div class="card-body">
        <form method="POST" action="" id="filiereForm" novalidate>

            <!-- Champ CODE -->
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
                           value="<?= $code_value ?>"
                           autocomplete="off"
                           spellcheck="false">
                </div>
                <div class="field-meta">
                    <span>Majuscules, sans espaces</span>
                    <span class="counter" id="codeCounter">0 / 10</span>
                </div>
            </div>

            <!-- Champ NOM -->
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
                           value="<?= $nom_value ?>">
                </div>
                <div class="field-meta">
                    <span>Nom officiel de la filière</span>
                    <span class="counter" id="nomCounter">0 / 50</span>
                </div>
            </div>

            <div class="divider"></div>

            <!-- ── Messages feedback (PHP) ─────────────────── -->
            <?php if ($form_error): ?>
                <div class="msg msg-error" id="feedbackMsg">
                    <span class="msg-icon"></span>
                    <span class="msg-text"><?= $form_error ?></span>
                    <span class="msg-close" onclick="this.parentElement.remove()">×</span>
                </div>
            <?php endif; ?>

            <?php if ($form_success): ?>
                <div class="msg msg-success" id="feedbackMsg">
                    <span class="msg-icon"></span>
                    <span class="msg-text"><?= $form_success ?></span>
                    <span class="msg-close" onclick="this.parentElement.remove()">×</span>
                </div>
            <?php endif; ?>

            <!-- ── Boutons d'action ─────────────────────────── -->
            <div class="actions">
                <button type="button"
                        class="btn btn-cancel"
                        onclick="window.location.href='../index.php'">
                    Annuler
                </button>

                <button type="submit" name="enregistrer" class="btn btn-save">
                    <!-- Icône disquette SVG -->
                    <svg width="16" height="16" viewBox="0 0 16 16" fill="none"
                         stroke="currentColor" stroke-width="2"
                         stroke-linecap="round" stroke-linejoin="round"
                         aria-hidden="true">
                        <path d="M13 2H4L2 4v9a1 1 0 0 0 1 1h10a1 1 0 0 0 1-1V3a1 1 0 0 0-1-1z"/>
                        <polyline points="11 2 11 7 5 7 5 2"/>
                        <polyline points="5 12 11 12"/>
                    </svg>
                    Enregistrer
                </button>
            </div>

        </form>
    </div><!-- /card-body -->
</div><!-- /card -->

<!-- Script du formulaire -->
<script src="../js/create.js"></script>
</body>
</html>