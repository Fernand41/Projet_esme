<?php
session_start();
require_once __DIR__ . '/connect.php';

$form_error = '';
$nom_value = '';
$prenom_value = '';
$form_success = '';

if (isset($_GET['registered'])) {
    $form_success = 'Inscription réussie. Connectez-vous avec votre nom, prénom et mot de passe.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['connexion'])) {
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $password = $_POST['password'] ?? '';

    $nom_value = htmlspecialchars($nom, ENT_QUOTES, 'UTF-8');
    $prenom_value = htmlspecialchars($prenom, ENT_QUOTES, 'UTF-8');

    if ($nom === '' || $prenom === '' || $password === '') {
        $form_error = 'Veuillez renseigner le nom, le prénom et le mot de passe.';
    } else {
        try {
            // Remplacez "etudiant" par le nom exact de votre table si nécessaire.
            $stmt = $db->prepare(
                "SELECT * FROM etudiant WHERE " .
                "(LOWER(nom) = LOWER(:nom) AND LOWER(prenom) = LOWER(:prenom)) " .
                "OR (LOWER(nom) = LOWER(:prenom) AND LOWER(prenom) = LOWER(:nom)) " .
                "LIMIT 1"
            );
            $stmt->execute([
                'nom' => $nom,
                'prenom' => $prenom,
            ]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user || !password_verify($password, $user['password'])) {
                $form_error = 'Nom, prénom ou mot de passe incorrect. Vérifiez que vous avez saisi les deux dans le bon ordre.';
            } else {
                $_SESSION['etudiant'] = [
                    'id' => $user['id'] ?? null,
                    'nom' => $user['nom'],
                    'prenom' => $user['prenom'],
                ];
                header('Location: filieres/index.php');
                exit;
            }
        } catch (PDOException $e) {
            $form_error = 'Erreur base de données : ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion étudiant — Faucon</title>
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
        <h1>Connexion étudiant</h1>
        <p>Connectez-vous avec votre nom, prénom et mot de passe.</p>
    </div>

    <div class="card-body">
        <?php if ($form_success): ?>
            <div class="msg msg-success" id="feedbackMsg">
                <span class="msg-icon">✅</span>
                <span class="msg-text"><?= $form_success ?></span>
                <span class="msg-close" onclick="this.parentElement.remove()">×</span>
            </div>
        <?php endif; ?>

        <?php if ($form_error): ?>
            <div class="msg msg-error" id="feedbackMsg">
                <span class="msg-icon">⚠️</span>
                <span class="msg-text"><?= $form_error ?></span>
                <span class="msg-close" onclick="this.parentElement.remove()">×</span>
            </div>
        <?php endif; ?>

        <form method="POST" action="" id="loginForm" novalidate>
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
                <div class="field-label">Mot de passe <span class="req">*</span></div>
                <div class="field-input-wrap pw-wrap">
                    <input type="password" id="password" name="password" placeholder="Mot de passe" required autocomplete="current-password">
                    <button type="button" class="toggle-password" onclick="togglePassword('password')" aria-label="Afficher le mot de passe">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                </div>
            </div>

            <div class="actions">
                <button type="submit" name="connexion" class="btn btn-save">Se connecter</button>
            </div>

            <div class="auth-actions">
                <a class="link" href="singup.php">Créer un compte</a>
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
