<?php
/* ============================================================
   ecoles/create.php — Faucon · Créer une école
   ============================================================ */

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../php_errors.log');

session_start();
require_once __DIR__ . '/../connect.php';

$intitule_value  = '';
$adresse_value   = '';
$telephone_value = '';
$form_error      = '';
$form_success    = '';

if (isset($_POST['enregistrer'])) {

    $intitule  = trim($_POST['intitule']  ?? '');
    $adresse   = trim($_POST['adresse']   ?? '');
    $telephone = trim($_POST['telephone'] ?? '');

    $intitule_value  = htmlspecialchars($intitule);
    $adresse_value   = htmlspecialchars($adresse);
    $telephone_value = htmlspecialchars($telephone);

    $errors = [];

    if (empty($intitule)) {
        $errors[] = "L'intitulé de l'école est obligatoire.";
    } elseif (strlen($intitule) > 100) {
        $errors[] = "L'intitulé ne peut pas dépasser 100 caractères.";
    }

    if (empty($adresse)) {
        $errors[] = "L'adresse est obligatoire.";
    } elseif (strlen($adresse) > 255) {
        $errors[] = "L'adresse ne peut pas dépasser 255 caractères.";
    }

    if (empty($telephone)) {
        $errors[] = "Le numéro de téléphone est obligatoire.";
    } elseif (!preg_match('/^[\d\s\+\-\(\)]{6,20}$/', $telephone)) {
        $errors[] = "Le numéro de téléphone n'est pas valide.";
    }

    // Gestion upload logo
    $logo_path = null;
    if (!empty($_FILES['logo']['name'])) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        $file_type     = mime_content_type($_FILES['logo']['tmp_name']);
        $file_size     = $_FILES['logo']['size'];

        if (!in_array($file_type, $allowed_types)) {
            $errors[] = "Le logo doit être une image (JPEG, PNG, WEBP ou GIF).";
        } elseif ($file_size > 2 * 1024 * 1024) {
            $errors[] = "Le logo ne doit pas dépasser 2 Mo.";
        } else {
            $ext       = pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION);
            $filename  = 'ecole_' . uniqid() . '.' . strtolower($ext);
            $dest_dir  = __DIR__ . '/../images/ecoles/';
            if (!is_dir($dest_dir)) mkdir($dest_dir, 0755, true);
            $dest_path = $dest_dir . $filename;

            if (!move_uploaded_file($_FILES['logo']['tmp_name'], $dest_path)) {
                $errors[] = "Erreur lors de l'enregistrement du logo.";
            } else {
                $logo_path = 'images/ecoles/' . $filename;
            }
        }
    }

    if (empty($errors)) {
        try {
            $stmt = $db->prepare("INSERT INTO ecoles (intitule, adresse, telephone, logo)
                                  VALUES (:intitule, :adresse, :telephone, :logo)");
            $stmt->execute([
                'intitule'  => $intitule,
                'adresse'   => $adresse,
                'telephone' => $telephone,
                'logo'      => $logo_path,
            ]);

            $form_success    = "L'école <strong>\"$intitule\"</strong> a été créée avec succès !";
            $intitule_value  = '';
            $adresse_value   = '';
            $telephone_value = '';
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
    <title>Créer une école — Faucon</title>
    <link rel="stylesheet" href="../css/shared.css">
    <link rel="stylesheet" href="../css/create.css">
    <style>
        .upload-preview {
            display: none; width: 80px; height: 80px;
            object-fit: cover; border-radius: 8px;
            border: 2px solid var(--accent); margin-top: 8px;
        }
        .upload-hint { font-size: 12px; color: var(--ink-muted); margin-top: 4px; }
    </style>
</head>
<body>

<div class="card">

    <div class="card-head">
        <a href="index.php" class="back-link" style="display:inline-flex;align-items:center;gap:6px;color:var(--ink-muted);text-decoration:none;font-size:13px;margin-bottom:10px;">
            <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="10 4 6 8 10 12"/></svg>
            Retour à la liste
        </a>
        <h1>Créer une école</h1>
        <p>Renseignez les informations pour ajouter une nouvelle école.</p>
    </div>

    <div class="card-body">
        <form method="POST" action="" enctype="multipart/form-data" id="ecoleForm" novalidate>

            <!-- Intitulé -->
            <div class="field">
                <div class="field-label">
                    Intitulé <span class="req">*</span>
                    <span class="hint">— 100 caractères max</span>
                </div>
                <div class="field-input-wrap">
                    <input type="text"
                           id="intitule"
                           name="intitule"
                           maxlength="100"
                           placeholder="ex : École Nationale Supérieure…"
                           value="<?= $intitule_value ?>"
                           autocomplete="off">
                </div>
                <div class="field-meta">
                    <span>Nom officiel de l'école</span>
                    <span class="counter" id="intituleCounter">0 / 100</span>
                </div>
            </div>

            <!-- Adresse -->
            <div class="field">
                <div class="field-label">
                    Adresse <span class="req">*</span>
                    <span class="hint">— 255 caractères max</span>
                </div>
                <div class="field-input-wrap">
                    <input type="text"
                           id="adresse"
                           name="adresse"
                           maxlength="255"
                           placeholder="ex : Rue du Lac, Cotonou"
                           value="<?= $adresse_value ?>">
                </div>
                <div class="field-meta">
                    <span>Adresse complète</span>
                    <span class="counter" id="adresseCounter">0 / 255</span>
                </div>
            </div>

            <!-- Téléphone -->
            <div class="field">
                <div class="field-label">
                    Téléphone <span class="req">*</span>
                    <span class="hint">— 20 caractères max</span>
                </div>
                <div class="field-input-wrap">
                    <span class="mono-tag">TEL</span>
                    <input type="tel"
                           id="telephone"
                           name="telephone"
                           class="has-tag"
                           maxlength="20"
                           placeholder="ex : +229 21 00 00 00"
                           value="<?= $telephone_value ?>"
                           autocomplete="off">
                </div>
                <div class="field-meta">
                    <span>Numéro de contact principal</span>
                    <span class="counter" id="telCounter">0 / 20</span>
                </div>
            </div>

            <!-- Logo -->
            <div class="field">
                <div class="field-label">
                    Logo
                    <span class="hint">— optionnel, 2 Mo max</span>
                </div>
                <div class="field-input-wrap">
                    <input type="file"
                           id="logo"
                           name="logo"
                           accept="image/jpeg,image/png,image/webp,image/gif"
                           onchange="previewLogo(this)">
                </div>
                <img id="logoPreview" class="upload-preview" alt="Aperçu logo">
                <p class="upload-hint">Formats acceptés : JPEG, PNG, WEBP, GIF</p>
            </div>

            <div class="divider"></div>

            <?php if ($form_error): ?>
                <div class="msg msg-error" id="feedbackMsg">
                    <span class="msg-icon">⚠️</span>
                    <span class="msg-text"><?= $form_error ?></span>
                    <span class="msg-close" onclick="this.parentElement.remove()">×</span>
                </div>
            <?php endif; ?>

            <?php if ($form_success): ?>
                <div class="msg msg-success" id="feedbackMsg">
                    <span class="msg-icon">✅</span>
                    <span class="msg-text"><?= $form_success ?></span>
                    <span class="msg-close" onclick="this.parentElement.remove()">×</span>
                </div>
            <?php endif; ?>

            <div class="actions">
                <button type="button" class="btn btn-cancel"
                        onclick="window.location.href='index.php'">
                    Annuler
                </button>
                <button type="submit" name="enregistrer" class="btn btn-save">
                    <svg width="16" height="16" viewBox="0 0 16 16" fill="none"
                         stroke="currentColor" stroke-width="2"
                         stroke-linecap="round" stroke-linejoin="round">
                        <path d="M13 2H4L2 4v9a1 1 0 0 0 1 1h10a1 1 0 0 0 1-1V3a1 1 0 0 0-1-1z"/>
                        <polyline points="11 2 11 7 5 7 5 2"/>
                        <polyline points="5 12 11 12"/>
                    </svg>
                    Enregistrer
                </button>
            </div>

        </form>
    </div>
</div>

<script src="../js/create.js"></script>
<script>
// Preview logo avant envoi
function previewLogo(input) {
    const preview = document.getElementById('logoPreview');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => {
            preview.src   = e.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(input.files[0]);
    } else {
        preview.style.display = 'none';
    }
}

// Compteurs de caractères
document.querySelectorAll('input[maxlength]').forEach(input => {
    const counterId = {
        intitule: 'intituleCounter',
        adresse:  'adresseCounter',
        telephone:'telCounter'
    }[input.id];
    if (!counterId) return;
    const counter = document.getElementById(counterId);
    const max = input.maxLength;
    input.addEventListener('input', () => {
        counter.textContent = input.value.length + ' / ' + max;
    });
});
</script>
</body>
</html>