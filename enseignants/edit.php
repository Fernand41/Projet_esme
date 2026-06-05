<?php
/* ============================================================
   enseignants/edit.php — Faucon · Modifier un enseignant
   ============================================================ */

error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require_once __DIR__ . '/../connect.php';

$form_error  = '';
$grades_list = ['Master', 'Doctorat', 'MA', 'MC', 'PT'];

// Vérifier l'id en GET
$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: index.php');
    exit;
}

// Charger l'enseignant existant
try {
    $stmt = $db->prepare("SELECT * FROM enseignants WHERE idens = :id");
    $stmt->execute(['id' => $id]);
    $enseignant = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $enseignant = null;
}

if (!$enseignant) {
    $_SESSION['flash'] = ['type' => 'error', 'msg' => "Enseignant introuvable."];
    header('Location: index.php');
    exit;
}

$nom_value        = htmlspecialchars($enseignant['nom']);
$prenom_value     = htmlspecialchars($enseignant['prenom']);
$sexe_value       = $enseignant['sexe'];
$grade_value      = $enseignant['grade'];
$diplome_value    = htmlspecialchars($enseignant['diplome']);
$specialite_value = htmlspecialchars($enseignant['specialite']);

// Traitement de la modification
if (isset($_POST['modifier'])) {
    $nom        = trim($_POST['nom']        ?? '');
    $prenom     = trim($_POST['prenom']     ?? '');
    $sexe       = trim($_POST['sexe']       ?? '');
    $grade      = trim($_POST['grade']      ?? '');
    $diplome    = trim($_POST['diplome']    ?? '');
    $specialite = trim($_POST['specialite'] ?? '');

    $nom_value        = htmlspecialchars($nom);
    $prenom_value     = htmlspecialchars($prenom);
    $sexe_value       = $sexe;
    $grade_value      = $grade;
    $diplome_value    = htmlspecialchars($diplome);
    $specialite_value = htmlspecialchars($specialite);

    $errors = [];

    if (empty($nom)) {
        $errors[] = "Le nom est obligatoire.";
    } elseif (strlen($nom) > 50) {
        $errors[] = "Le nom ne peut pas dépasser 50 caractères.";
    }

    if (empty($prenom)) {
        $errors[] = "Le prénom est obligatoire.";
    } elseif (strlen($prenom) > 50) {
        $errors[] = "Le prénom ne peut pas dépasser 50 caractères.";
    }

    if (empty($sexe) || !in_array($sexe, ['M', 'F'])) {
        $errors[] = "Le sexe est obligatoire.";
    }

    if (empty($grade) || !in_array($grade, $grades_list)) {
        $errors[] = "Veuillez sélectionner un grade valide.";
    }

    if (empty($diplome)) {
        $errors[] = "Le diplôme est obligatoire.";
    } elseif (strlen($diplome) > 100) {
        $errors[] = "Le diplôme ne peut pas dépasser 100 caractères.";
    }

    if (empty($specialite)) {
        $errors[] = "La spécialité est obligatoire.";
    } elseif (strlen($specialite) > 100) {
        $errors[] = "La spécialité ne peut pas dépasser 100 caractères.";
    }

    // Nouvelle photo (optionnelle)
    $photo_path = $enseignant['photo']; // conserver l'ancienne par défaut
    if (!empty($_FILES['photo']['name'])) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        $file_type     = mime_content_type($_FILES['photo']['tmp_name']);
        $file_size     = $_FILES['photo']['size'];

        if (!in_array($file_type, $allowed_types)) {
            $errors[] = "La photo doit être une image (JPEG, PNG, WEBP ou GIF).";
        } elseif ($file_size > 2 * 1024 * 1024) {
            $errors[] = "La photo ne doit pas dépasser 2 Mo.";
        } else {
            $ext      = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
            $filename = 'enseignant_' . uniqid() . '.' . strtolower($ext);
            $dest_dir = __DIR__ . '/../images/enseignants/';
            if (!is_dir($dest_dir)) mkdir($dest_dir, 0755, true);
            $dest_path = $dest_dir . $filename;

            if (!move_uploaded_file($_FILES['photo']['tmp_name'], $dest_path)) {
                $errors[] = "Erreur lors de l'enregistrement de la photo.";
            } else {
                // Supprimer l'ancienne photo si elle existe
                if (!empty($enseignant['photo'])) {
                    $old_path = __DIR__ . '/../' . $enseignant['photo'];
                    if (file_exists($old_path)) @unlink($old_path);
                }
                $photo_path = 'images/enseignants/' . $filename;
            }
        }
    }

    // Suppression photo si case cochée
    if (isset($_POST['supprimer_photo']) && empty($_FILES['photo']['name'])) {
        if (!empty($enseignant['photo'])) {
            $old_path = __DIR__ . '/../' . $enseignant['photo'];
            if (file_exists($old_path)) @unlink($old_path);
        }
        $photo_path = null;
    }

    if (empty($errors)) {
        try {
            $upd = $db->prepare("UPDATE enseignants
                                 SET nom=:nom, prenom=:prenom, sexe=:sexe,
                                     grade=:grade, diplome=:diplome,
                                     specialite=:specialite, photo=:photo
                                 WHERE idens=:id");
            $upd->execute([
                'nom'        => $nom,
                'prenom'     => $prenom,
                'sexe'       => $sexe,
                'grade'      => $grade,
                'diplome'    => $diplome,
                'specialite' => $specialite,
                'photo'      => $photo_path,
                'id'         => $id,
            ]);

            $_SESSION['flash'] = [
                'type' => 'success',
                'msg'  => "L'enseignant <strong>\"$prenom $nom\"</strong> a été mis à jour avec succès !"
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
    <title>Modifier l'enseignant — Faucon</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="../css/shared.css">
    <link rel="stylesheet" href="../css/form.css">
    <style>
        .avatar-edit {
            width: 80px; height: 80px; border-radius: 50%;
            object-fit: cover; border: 3px solid var(--accent);
            display: block; margin-bottom: 8px;
        }
        .avatar-placeholder-edit {
            width: 80px; height: 80px; border-radius: 50%;
            background: var(--accent-light, #ede9fe);
            display: flex; align-items: center; justify-content: center;
            font-size: 26px; font-weight: 700; color: var(--accent);
            border: 3px solid var(--accent); margin-bottom: 8px;
        }
        .upload-hint { font-size: 12px; color: var(--ink-muted); margin-top: 4px; }
        select.select-field {
            width: 100%; padding: 9px 12px; border-radius: 8px;
            border: 1.5px solid var(--border); background: var(--surface);
            color: var(--ink); font-size: 14px; outline: none;
            transition: border-color .18s;
        }
        select.select-field:focus { border-color: var(--accent); }
        .radio-group { display: flex; gap: 20px; align-items: center; padding: 6px 0; }
        .radio-group label { display: flex; align-items: center; gap: 6px; cursor: pointer; font-size: 14px; color: var(--ink); }
        .radio-group input[type="radio"] { accent-color: var(--accent); width: 16px; height: 16px; }
        .del-photo-label { display: flex; align-items: center; gap: 6px; font-size: 13px; color: #ef4444; cursor: pointer; margin-top: 6px; }
    </style>
</head>
<body>

<div class="card">

    <div class="card-head">
        <a href="index.php" class="back-link">
            <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="10 4 6 8 10 12"/></svg>
            Retour à la liste
        </a>
        <h1>Modifier l'enseignant</h1>
        <p>Mettez à jour les informations de cet enseignant.</p>
        <div class="current-info">
            <span><?php echo htmlspecialchars($enseignant['prenom'] . ' ' . $enseignant['nom']); ?></span>
            <span class="tag"><?php echo htmlspecialchars($enseignant['grade']); ?></span>
        </div>
    </div>

    <div class="card-body">
        <form method="POST" action="" enctype="multipart/form-data" id="editForm" novalidate>

            <!-- Nom -->
            <div class="field">
                <div class="field-label">
                    Nom <span class="req">*</span>
                    <span class="hint">— 50 caractères max</span>
                </div>
                <div class="field-input-wrap">
                    <input type="text" id="nom" name="nom" maxlength="50"
                           value="<?= $nom_value ?>" autocomplete="off">
                </div>
                <div class="field-meta">
                    <span>Nom de famille</span>
                    <span class="counter" id="nomCounter">0 / 50</span>
                </div>
            </div>

            <!-- Prénom -->
            <div class="field">
                <div class="field-label">
                    Prénom <span class="req">*</span>
                    <span class="hint">— 50 caractères max</span>
                </div>
                <div class="field-input-wrap">
                    <input type="text" id="prenom" name="prenom" maxlength="50"
                           value="<?= $prenom_value ?>" autocomplete="off">
                </div>
                <div class="field-meta">
                    <span>Prénom(s)</span>
                    <span class="counter" id="prenomCounter">0 / 50</span>
                </div>
            </div>

            <!-- Sexe -->
            <div class="field">
                <div class="field-label">Sexe <span class="req">*</span></div>
                <div class="radio-group">
                    <label>
                        <input type="radio" name="sexe" value="M" <?= $sexe_value === 'M' ? 'checked' : '' ?>>
                        Masculin
                    </label>
                    <label>
                        <input type="radio" name="sexe" value="F" <?= $sexe_value === 'F' ? 'checked' : '' ?>>
                        Féminin
                    </label>
                </div>
            </div>

            <!-- Grade -->
            <div class="field">
                <div class="field-label">Grade <span class="req">*</span></div>
                <div class="field-input-wrap">
                    <select id="grade" name="grade" class="select-field">
                        <option value="">— Sélectionnez un grade —</option>
                        <?php foreach (['Master', 'MA', 'MC', 'PT'] as $g): ?>
                            <option value="<?= $g ?>" <?= $grade_value === $g ? 'selected' : '' ?>>
                                <?= $g ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- Diplôme -->
            <div class="field">
                <div class="field-label">
                    Diplôme <span class="req">*</span>
                    <span class="hint">— 100 caractères max</span>
                </div>
                <div class="field-input-wrap">
                    <input type="text" id="diplome" name="diplome" maxlength="100"
                           value="<?= $diplome_value ?>" autocomplete="off">
                </div>
                <div class="field-meta">
                    <span>Diplôme le plus élevé</span>
                    <span class="counter" id="diplomeCounter">0 / 100</span>
                </div>
            </div>

            <!-- Spécialité -->
            <div class="field">
                <div class="field-label">
                    Spécialité <span class="req">*</span>
                    <span class="hint">— 100 caractères max</span>
                </div>
                <div class="field-input-wrap">
                    <input type="text" id="specialite" name="specialite" maxlength="100"
                           value="<?= $specialite_value ?>" autocomplete="off">
                </div>
                <div class="field-meta">
                    <span>Domaine de spécialisation</span>
                    <span class="counter" id="specialiteCounter">0 / 100</span>
                </div>
            </div>

            <!-- Photo -->
            <div class="field">
                <div class="field-label">
                    Photo
                    <span class="hint">— optionnel, remplace l'actuelle</span>
                </div>

                <?php if (!empty($enseignant['photo']) && file_exists(__DIR__ . '/../' . $enseignant['photo'])): ?>
                    <img class="avatar-edit"
                         src="../<?= htmlspecialchars($enseignant['photo']) ?>"
                         alt="Photo actuelle" id="photoPreview">
                <?php else: ?>
                    <?php
                        $initials = strtoupper(mb_substr($enseignant['prenom'], 0, 1) . mb_substr($enseignant['nom'], 0, 1));
                    ?>
                    <div class="avatar-placeholder-edit" id="photoPlaceholder"><?= $initials ?></div>
                    <img class="avatar-edit" id="photoPreview" style="display:none" alt="Aperçu photo">
                <?php endif; ?>

                <div class="field-input-wrap">
                    <input type="file" id="photo" name="photo"
                           accept="image/jpeg,image/png,image/webp,image/gif"
                           onchange="previewPhoto(this)">
                </div>
                <p class="upload-hint">Formats acceptés : JPEG, PNG, WEBP, GIF</p>

                <?php if (!empty($enseignant['photo'])): ?>
                <label class="del-photo-label">
                    <input type="checkbox" name="supprimer_photo" value="1">
                    Supprimer la photo actuelle
                </label>
                <?php endif; ?>
            </div>

            <div class="divider"></div>

            <?php if ($form_error): ?>
            <div class="msg msg-error" id="feedbackMsg">
                <span class="msg-icon">⚠️</span>
                <span class="msg-text"><?= $form_error ?></span>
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
function previewPhoto(input) {
    const preview = document.getElementById('photoPreview');
    const placeholder = document.getElementById('photoPlaceholder');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => {
            preview.src = e.target.result;
            preview.style.display = 'block';
            if (placeholder) placeholder.style.display = 'none';
        };
        reader.readAsDataURL(input.files[0]);
    }
}

// Compteurs
const counters = { nom: 'nomCounter', prenom: 'prenomCounter', diplome: 'diplomeCounter', specialite: 'specialiteCounter' };
document.querySelectorAll('input[maxlength]').forEach(input => {
    const counterId = counters[input.id];
    if (!counterId) return;
    const counter = document.getElementById(counterId);
    const max = input.maxLength;
    counter.textContent = input.value.length + ' / ' + max;
    input.addEventListener('input', () => {
        counter.textContent = input.value.length + ' / ' + max;
    });
});
</script>
</body>
</html>