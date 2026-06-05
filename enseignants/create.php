<?php
/* ============================================================
   enseignants/create.php — Faucon · Créer un enseignant
   ============================================================ */

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../php_errors.log');

session_start();
require_once __DIR__ . '/../connect.php';

$nom_value        = '';
$prenom_value     = '';
$sexe_value       = '';
$grade_value      = '';
$diplome_value    = '';
$specialite_value = '';
$form_error       = '';
$form_success     = '';

$grades_list = ['Master', 'Doctorat', 'MA', 'MC', 'PT'];

if (isset($_POST['enregistrer'])) {

    $nom        = trim($_POST['nom']        ?? '');
    $prenom     = trim($_POST['prenom']     ?? '');
    $sexe       = trim($_POST['sexe']       ?? '');
    $grade      = trim($_POST['grade']      ?? '');
    $diplome    = trim($_POST['diplome']    ?? '');
    $specialite = trim($_POST['specialite'] ?? '');

    $nom_value        = htmlspecialchars($nom);
    $prenom_value     = htmlspecialchars($prenom);
    $sexe_value       = htmlspecialchars($sexe);
    $grade_value      = htmlspecialchars($grade);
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

    // Gestion upload photo
    $photo_path = null;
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
                $photo_path = 'images/enseignants/' . $filename;
            }
        }
    }

    if (empty($errors)) {
        try {
            $stmt = $db->prepare("INSERT INTO enseignants (nom, prenom, sexe, grade, diplome, specialite, photo)
                                  VALUES (:nom, :prenom, :sexe, :grade, :diplome, :specialite, :photo)");
            $stmt->execute([
                'nom'        => $nom,
                'prenom'     => $prenom,
                'sexe'       => $sexe,
                'grade'      => $grade,
                'diplome'    => $diplome,
                'specialite' => $specialite,
                'photo'      => $photo_path,
            ]);

            $form_success     = "L'enseignant <strong>\"$prenom $nom\"</strong> a été créé avec succès !";
            $nom_value        = '';
            $prenom_value     = '';
            $sexe_value       = '';
            $grade_value      = '';
            $diplome_value    = '';
            $specialite_value = '';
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
    <title>Créer un enseignant — Faucon</title>
    <link rel="stylesheet" href="../css/shared.css">
    <link rel="stylesheet" href="../css/create.css">
    <style>
        .upload-preview {
            display: none; width: 80px; height: 80px;
            object-fit: cover; border-radius: 50%;
            border: 2px solid var(--accent); margin-top: 8px;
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
    </style>
</head>
<body>

<div class="card">

    <div class="card-head">
        <a href="index.php" class="back-link" style="display:inline-flex;align-items:center;gap:6px;color:var(--ink-muted);text-decoration:none;font-size:13px;margin-bottom:10px;">
            <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="10 4 6 8 10 12"/></svg>
            Retour à la liste
        </a>
        <h1>Créer un enseignant</h1>
        <p>Renseignez les informations pour ajouter un nouvel enseignant.</p>
    </div>

    <div class="card-body">
        <form method="POST" action="" enctype="multipart/form-data" id="enseignantForm" novalidate>

            <!-- Nom -->
            <div class="field">
                <div class="field-label">
                    Nom <span class="req">*</span>
                    <span class="hint">— 50 caractères max</span>
                </div>
                <div class="field-input-wrap">
                    <input type="text" id="nom" name="nom" maxlength="50"
                           placeholder="ex : AGBOTON"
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
                           placeholder="ex : Kofi"
                           value="<?= $prenom_value ?>" autocomplete="off">
                </div>
                <div class="field-meta">
                    <span>Prénom(s)</span>
                    <span class="counter" id="prenomCounter">0 / 50</span>
                </div>
            </div>

            <!-- Sexe -->
            <div class="field">
                <div class="field-label">
                    Sexe <span class="req">*</span>
                </div>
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
                <div class="field-label">
                    Grade <span class="req">*</span>
                </div>
                <div class="field-input-wrap">
                    <select id="grade" name="grade" class="select-field">
                        <option value="">— Sélectionnez un grade —</option>
                        <?php foreach ($grades_list as $g): ?>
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
                           placeholder="ex : Doctorat en Informatique"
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
                           placeholder="ex : Réseaux et Télécommunications"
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
                    <span class="hint">— optionnel, 2 Mo max</span>
                </div>
                <div class="field-input-wrap">
                    <input type="file" id="photo" name="photo"
                           accept="image/jpeg,image/png,image/webp,image/gif"
                           onchange="previewPhoto(this)">
                </div>
                <img id="photoPreview" class="upload-preview" alt="Aperçu photo">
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
function previewPhoto(input) {
    const preview = document.getElementById('photoPreview');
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

// Compteurs de caractères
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