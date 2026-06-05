<?php
/* ============================================================
   ecoles/edit.php — Faucon · Modifier une école
   ============================================================ */

error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require_once __DIR__ . '/../connect.php';

$form_error = '';

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: index.php');
    exit;
}

// Charger l'école existante
try {
    $stmt  = $db->prepare("SELECT * FROM ecoles WHERE idecole = :id");
    $stmt->execute(['id' => $id]);
    $ecole = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $ecole = null;
}

if (!$ecole) {
    $_SESSION['flash'] = ['type' => 'error', 'msg' => "École introuvable."];
    header('Location: index.php');
    exit;
}

$intitule_value  = htmlspecialchars($ecole['intitule']);
$adresse_value   = htmlspecialchars($ecole['adresse']);
$telephone_value = htmlspecialchars($ecole['telephone']);
$logo_actuel     = $ecole['logo'];

// Traitement modification
if (isset($_POST['modifier'])) {

    $intitule  = trim($_POST['intitule']  ?? '');
    $adresse   = trim($_POST['adresse']   ?? '');
    $telephone = trim($_POST['telephone'] ?? '');

    $intitule_value  = htmlspecialchars($intitule);
    $adresse_value   = htmlspecialchars($adresse);
    $telephone_value = htmlspecialchars($telephone);

    $errors = [];

    if (empty($intitule)) {
        $errors[] = "L'intitulé est obligatoire.";
    } elseif (strlen($intitule) > 100) {
        $errors[] = "L'intitulé ne peut pas dépasser 100 caractères.";
    }

    if (empty($adresse)) {
        $errors[] = "L'adresse est obligatoire.";
    } elseif (strlen($adresse) > 255) {
        $errors[] = "L'adresse ne peut pas dépasser 255 caractères.";
    }

    if (empty($telephone)) {
        $errors[] = "Le téléphone est obligatoire.";
    } elseif (!preg_match('/^[\d\s\+\-\(\)]{6,20}$/', $telephone)) {
        $errors[] = "Le numéro de téléphone n'est pas valide.";
    }

    // Nouveau logo ?
    $new_logo = $logo_actuel; // on garde l'ancien par défaut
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
                // Supprimer l'ancien logo si il existe
                if (!empty($logo_actuel) && file_exists(__DIR__ . '/../' . $logo_actuel)) {
                    unlink(__DIR__ . '/../' . $logo_actuel);
                }
                $new_logo = 'images/ecoles/' . $filename;
            }
        }
    }

    // Supprimer le logo si la case est cochée
    if (isset($_POST['supprimer_logo']) && empty($_FILES['logo']['name'])) {
        if (!empty($logo_actuel) && file_exists(__DIR__ . '/../' . $logo_actuel)) {
            unlink(__DIR__ . '/../' . $logo_actuel);
        }
        $new_logo = null;
    }

    if (empty($errors)) {
        try {
            $upd = $db->prepare("UPDATE ecoles
                                 SET intitule = :intitule, adresse = :adresse,
                                     telephone = :telephone, logo = :logo
                                 WHERE idecole = :id");
            $upd->execute([
                'intitule'  => $intitule,
                'adresse'   => $adresse,
                'telephone' => $telephone,
                'logo'      => $new_logo,
                'id'        => $id,
            ]);

            $_SESSION['flash'] = [
                'type' => 'success',
                'msg'  => "L'école <strong>\"$intitule\"</strong> a été mise à jour avec succès !"
            ];
            header('Location: index.php');
            exit;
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
    <title>Modifier l'école — Faucon</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="../css/shared.css">
    <link rel="stylesheet" href="../css/form.css">
    <style>
        .logo-current { display:flex; align-items:center; gap:10px; margin-top:8px; }
        .logo-current img {
            width:60px; height:60px; object-fit:cover;
            border-radius:8px; border:1px solid var(--border);
        }
        .logo-current .logo-label { font-size:12px; color:var(--ink-muted); }
        .upload-preview {
            display:none; width:60px; height:60px;
            object-fit:cover; border-radius:8px;
            border:2px solid var(--accent); margin-top:8px;
        }
        .del-logo-wrap { display:flex; align-items:center; gap:6px; margin-top:6px; font-size:13px; color:var(--ink-muted); }
    </style>
</head>
<body>

<div class="card">

    <div class="card-head">
        <a href="index.php" class="back-link">
            <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="10 4 6 8 10 12"/>
            </svg>
            Retour à la liste
        </a>
        <h1>Modifier l'école</h1>
        <p>Mettez à jour les informations de cette école.</p>
        <div class="current-info">
            <span><?php echo htmlspecialchars($ecole['intitule']); ?></span>
        </div>
    </div>

    <div class="card-body">
        <form method="POST" action="" enctype="multipart/form-data" id="editForm" novalidate>

            <!-- Intitulé -->
            <div class="field">
                <div class="field-label">
                    Intitulé <span class="req">*</span>
                    <span class="hint">— 100 caractères max</span>
                </div>
                <div class="field-input-wrap">
                    <input type="text" id="intitule" name="intitule"
                           maxlength="100"
                           placeholder="ex : École Nationale Supérieure…"
                           value="<?php echo $intitule_value; ?>"
                           autocomplete="off">
                </div>
                <div class="field-meta">
                    <span>Nom officiel de l'école</span>
                    <span class="counter" id="intituleCounter"><?php echo strlen($ecole['intitule']); ?> / 100</span>
                </div>
            </div>

            <!-- Adresse -->
            <div class="field">
                <div class="field-label">
                    Adresse <span class="req">*</span>
                    <span class="hint">— 255 caractères max</span>
                </div>
                <div class="field-input-wrap">
                    <input type="text" id="adresse" name="adresse"
                           maxlength="255"
                           placeholder="ex : Rue du Lac, Cotonou"
                           value="<?php echo $adresse_value; ?>">
                </div>
                <div class="field-meta">
                    <span>Adresse complète</span>
                    <span class="counter" id="adresseCounter"><?php echo strlen($ecole['adresse']); ?> / 255</span>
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
                    <input type="tel" id="telephone" name="telephone"
                           class="has-tag" maxlength="20"
                           placeholder="ex : +229 21 00 00 00"
                           value="<?php echo $telephone_value; ?>"
                           autocomplete="off">
                </div>
                <div class="field-meta">
                    <span>Numéro de contact principal</span>
                    <span class="counter" id="telCounter"><?php echo strlen($ecole['telephone']); ?> / 20</span>
                </div>
            </div>

            <!-- Logo -->
            <div class="field">
                <div class="field-label">
                    Logo
                    <span class="hint">— laisser vide pour conserver l'actuel</span>
                </div>

                <?php if (!empty($logo_actuel) && file_exists(__DIR__ . '/../' . $logo_actuel)): ?>
                <div class="logo-current">
                    <img src="../<?php echo htmlspecialchars($logo_actuel); ?>" alt="Logo actuel" id="logoActuel">
                    <span class="logo-label">Logo actuel</span>
                </div>
                <div class="del-logo-wrap">
                    <input type="checkbox" name="supprimer_logo" id="supprimer_logo" value="1">
                    <label for="supprimer_logo">Supprimer le logo actuel</label>
                </div>
                <?php endif; ?>

                <div class="field-input-wrap" style="margin-top:8px;">
                    <input type="file" id="logo" name="logo"
                           accept="image/jpeg,image/png,image/webp,image/gif"
                           onchange="previewLogo(this)">
                </div>
                <img id="logoPreview" class="upload-preview" alt="Aperçu">
            </div>

            <div class="divider"></div>

            <?php if ($form_error): ?>
            <div class="msg msg-error" id="feedbackMsg">
                <span class="msg-icon">⚠️</span>
                <span class="msg-text"><?php echo $form_error; ?></span>
                <span class="msg-close" onclick="this.parentElement.remove()">×</span>
            </div>
            <?php endif; ?>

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
<script>
function previewLogo(input) {
    const preview = document.getElementById('logoPreview');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => {
            preview.src = e.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(input.files[0]);
    } else {
        preview.style.display = 'none';
    }
}

document.querySelectorAll('input[maxlength]').forEach(input => {
    const map = { intitule:'intituleCounter', adresse:'adresseCounter', telephone:'telCounter' };
    const counterId = map[input.id];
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