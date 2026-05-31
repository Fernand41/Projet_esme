<?php
session_start();
require_once __DIR__ . '/connect.php';

$form_error = '';
$nom_value = '';
$prenom_value = '';
$sexe_value = '';
$id_filiere_value = '';
$photo_value = '';
$filieres = [];

try {
    $stmt = $db->query('SELECT id, nom FROM filieres ORDER BY nom');
    $filieres = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Pas de blocage, le formulaire affichera un select vide si la table filieres est introuvable.
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['inscrire'])) {
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $sexe = $_POST['sexe'] ?? '';
    $id_filiere = $_POST['id_filiere'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    $nom_value = htmlspecialchars($nom, ENT_QUOTES, 'UTF-8');
    $prenom_value = htmlspecialchars($prenom, ENT_QUOTES, 'UTF-8');
    $sexe_value = $sexe;
    $id_filiere_value = $id_filiere;

    $errors = [];

    if ($nom === '') {
        $errors[] = 'Le nom est requis.';
    }
    if ($prenom === '') {
        $errors[] = 'Le prénom est requis.';
    }
    if (!in_array($sexe, ['M', 'F'], true)) {
        $errors[] = 'Le sexe est requis.';
    }
    if ($id_filiere === '' || !ctype_digit($id_filiere)) {
        $errors[] = 'La filière est requise.';
    }
    if ($password === '') {
        $errors[] = 'Le mot de passe est requis.';
    } elseif (strlen($password) < 6) {
        $errors[] = 'Le mot de passe doit comporter au moins 6 caractères.';
    }
    if ($password !== $confirm_password) {
        $errors[] = 'Les mots de passe ne correspondent pas.';
    }

    $photoPath = null;
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Erreur lors de l’upload de la photo.';
        } else {
            $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
            $fileInfo = pathinfo($_FILES['photo']['name']);
            $extension = strtolower($fileInfo['extension'] ?? '');
            $mimeType = mime_content_type($_FILES['photo']['tmp_name']);

            if (!isset($allowed[$extension]) || $allowed[$extension] !== $mimeType) {
                $errors[] = 'La photo doit être au format JPG ou PNG.';
            } else {
                $uploadDir = __DIR__ . '/images/etudiants';
                if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
                    $errors[] = 'Impossible de créer le dossier de stockage des photos.';
                } else {
                    $filename = uniqid('etudiant_', true) . '.' . $extension;
                    $destination = $uploadDir . '/' . $filename;
                    if (move_uploaded_file($_FILES['photo']['tmp_name'], $destination)) {
                        $photoPath = 'images/etudiants/' . $filename;
                        $photo_value = $photoPath;
                    } else {
                        $errors[] = 'Impossible d’enregistrer la photo.';
                    }
                }
            }
        }
    } else {
        $errors[] = 'La photo est requise.';
    }

    if (empty($errors)) {
        try {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $db->prepare('INSERT INTO etudiant (nom, prenom, sexe, photo, id_filiere, password) VALUES (:nom, :prenom, :sexe, :photo, :id_filiere, :password)');
            $stmt->execute([
                'nom' => $nom,
                'prenom' => $prenom,
                'sexe' => $sexe,
                'photo' => $photoPath,
                'id_filiere' => $id_filiere,
                'password' => $hashedPassword,
            ]);

            header('Location: login.php?registered=1');
            exit;
        } catch (PDOException $e) {
            $form_error = 'Erreur base de données : ' . $e->getMessage();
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
    <title>Inscription étudiant — Faucon</title>
    <link rel="stylesheet" href="css/create.css">
    <style>
        .auth-actions { display: flex; justify-content: space-between; gap: 12px; align-items: center; margin-top: 12px; }
        .auth-actions .link { font-size: 13px; color: #5b4ef8; text-decoration: none; }
        .auth-actions .link:hover { text-decoration: underline; }
        .pw-wrap { position: relative; }
        .pw-wrap input { width: 100%; }
        .toggle-password {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            border: none;
            background: transparent;
            cursor: pointer;
            color: #5b4ef8;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 6px;
        }
        .toggle-password svg { width: 16px; height: 16px; }
    </style>
</head>
<body>
<div class="card">
    <div class="card-head">
        <h1>Créer un compte étudiant</h1>
        <p>Inscris-toi avec ton nom, ton prénom, ta filière, ton sexe et une photo.</p>
    </div>

    <div class="card-body">
        <?php if ($form_error): ?>
            <div class="msg msg-error" id="feedbackMsg">
                <span class="msg-icon">⚠️</span>
                <span class="msg-text"><?= $form_error ?></span>
                <span class="msg-close" onclick="this.parentElement.remove()">×</span>
            </div>
        <?php endif; ?>

        <form method="POST" action="" id="signupForm" enctype="multipart/form-data" novalidate>
            <div class="field">
                <div class="field-label">Nom <span class="req">*</span></div>
                <div class="field-input-wrap">
                    <input type="text" id="nom" name="nom" placeholder="Nom" value="<?= $nom_value ?>" required autocomplete="family-name">
                </div>
            </div>

            <div class="field">
                <div class="field-label">Prénom <span class="req">*</span></div>
                <div class="field-input-wrap">
                    <input type="text" id="prenom" name="prenom" placeholder="Prénom" value="<?= $prenom_value ?>" required autocomplete="given-name">
                </div>
            </div>

            <div class="field">
                <div class="field-label">Sexe <span class="req">*</span></div>
                <div class="field-input-wrap">
                    <select name="sexe" id="sexe" required>
                        <option value="">Choisir le sexe</option>
                        <option value="M" <?= $sexe_value === 'M' ? 'selected' : '' ?>>Masculin</option>
                        <option value="F" <?= $sexe_value === 'F' ? 'selected' : '' ?>>Féminin</option>
                    </select>
                </div>
            </div>

            <div class="field">
                <div class="field-label">Filière <span class="req">*</span></div>
                <div class="field-input-wrap">
                    <select name="id_filiere" id="id_filiere" required>
                        <option value="">Choisir la filière</option>
                        <?php foreach ($filieres as $filiere): ?>
                            <option value="<?= htmlspecialchars($filiere['id'], ENT_QUOTES, 'UTF-8') ?>" <?= $id_filiere_value === (string)$filiere['id'] ? 'selected' : '' ?>><?= htmlspecialchars($filiere['nom'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="field">
                <div class="field-label">Photo de l'étudiant <span class="req">*</span></div>
                <div class="field-input-wrap">
                    <input type="file" id="photo" name="photo" accept="image/jpeg,image/png" required>
                </div>
            </div>

            <div class="field">
                <div class="field-label">Mot de passe <span class="req">*</span></div>
                <div class="field-input-wrap pw-wrap">
                    <input type="password" id="password" name="password" placeholder="Mot de passe" required autocomplete="new-password">
                    <button type="button" class="toggle-password" onclick="togglePassword('password')" aria-label="Afficher le mot de passe">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                </div>
            </div>

            <div class="field">
                <div class="field-label">Confirmer le mot de passe <span class="req">*</span></div>
                <div class="field-input-wrap pw-wrap">
                    <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirmer le mot de passe" required autocomplete="new-password">
                    <button type="button" class="toggle-password" onclick="togglePassword('confirm_password')" aria-label="Afficher le mot de passe">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                </div>
            </div>

            <div class="actions">
                <button type="submit" name="inscrire" class="btn btn-save">Créer mon compte</button>
            </div>

            <div class="auth-actions">
                <a class="link" href="login.php">J'ai déjà un compte</a>
            </div>
        </form>
    </div>
</div>

<script>
    function togglePassword(fieldId) {
        const field = document.getElementById(fieldId);
        field.type = field.type === 'password' ? 'text' : 'password';
    }
</script>
</body>
</html>
