<?php
/* ============================================================
   inscription/edit.php — Faucon · Modifier une inscription
   ============================================================ */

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

// Charger l'inscription existante
try {
    $stmt = $db->prepare("SELECT * FROM inscription WHERE id = :id");
    $stmt->execute(['id' => $id]);
    $inscription = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $inscription = null;
}

if (!$inscription) {
    $_SESSION['flash'] = ['type' => 'error', 'msg' => "Inscription introuvable."];
    header('Location: index.php');
    exit;
}

// Charger les listes déroulantes
try {
    $etudiants_stmt = $db->query("SELECT id, prenom, nom FROM etudiant ORDER BY nom ASC, prenom ASC");
    $etudiants = $etudiants_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $filieres_stmt = $db->query("SELECT id, code, nom FROM filieres ORDER BY code ASC");
    $filieres = $filieres_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $ecoles_stmt = $db->query("SELECT idecole, intitule FROM ecoles ORDER BY intitule ASC");
    $ecoles = $ecoles_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $etudiants = $filieres = $ecoles = [];
}

$id_etudiant_value = htmlspecialchars($inscription['id_etudiant']);
$id_filiere_value  = htmlspecialchars($inscription['id_filiere']);
$id_ecole_value    = htmlspecialchars($inscription['id_ecole']);
$date_value        = htmlspecialchars($inscription['date']);
$montant_value     = htmlspecialchars($inscription['montant']);

// Traitement de la modification
if (isset($_POST['modifier'])) {
    $id_etudiant = intval($_POST['id_etudiant'] ?? 0);
    $id_filiere  = intval($_POST['id_filiere']  ?? 0);
    $id_ecole    = intval($_POST['id_ecole']    ?? 0);
    $date        = trim($_POST['date']          ?? '');
    $montant     = trim($_POST['montant']       ?? '');

    $id_etudiant_value = $id_etudiant;
    $id_filiere_value  = $id_filiere;
    $id_ecole_value    = $id_ecole;
    $date_value        = htmlspecialchars($date);
    $montant_value     = htmlspecialchars($montant);

    $errors = [];

    if ($id_etudiant <= 0) {
        $errors[] = "Veuillez sélectionner un étudiant.";
    }

    if ($id_filiere <= 0) {
        $errors[] = "Veuillez sélectionner une filière.";
    }

    if ($id_ecole <= 0) {
        $errors[] = "Veuillez sélectionner une école.";
    }

    if (empty($date)) {
        $errors[] = "La date d'inscription est obligatoire.";
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        $errors[] = "Le format de la date n'est pas valide (YYYY-MM-DD).";
    } else {
        $d = DateTime::createFromFormat('Y-m-d', $date);
        if (!$d || $d->format('Y-m-d') !== $date) {
            $errors[] = "La date n'est pas valide.";
        }
    }

    if (empty($montant)) {
        $errors[] = "Le montant est obligatoire.";
    } elseif (!is_numeric($montant) || $montant < 0) {
        $errors[] = "Le montant doit être un nombre positif.";
    }

    if (empty($errors)) {
        try {
            // Vérifier que l'étudiant n'est pas déjà inscrit dans cette école/filière (autre que celle-ci)
            $check = $db->prepare("SELECT COUNT(*) FROM inscription 
                                   WHERE id_etudiant = :id_etudiant 
                                   AND id_filiere = :id_filiere 
                                   AND id_ecole = :id_ecole
                                   AND id != :id");
            $check->execute([
                'id_etudiant' => $id_etudiant,
                'id_filiere' => $id_filiere,
                'id_ecole' => $id_ecole,
                'id' => $id
            ]);
            
            if ($check->fetchColumn() > 0) {
                $form_error = "Cet étudiant est déjà inscrit dans cette filière et école.";
            } else {
                $upd = $db->prepare("UPDATE inscription 
                                     SET id_etudiant = :id_etudiant, 
                                         id_filiere = :id_filiere, 
                                         id_ecole = :id_ecole, 
                                         date = :date, 
                                         montant = :montant 
                                     WHERE id = :id");
                $upd->execute([
                    'id_etudiant' => $id_etudiant,
                    'id_filiere' => $id_filiere,
                    'id_ecole' => $id_ecole,
                    'date' => $date,
                    'montant' => $montant,
                    'id' => $id
                ]);

                // Récupérer le nom de l'étudiant pour le message
                $student = $db->prepare("SELECT nom, prenom FROM etudiant WHERE id = :id");
                $student->execute(['id' => $id_etudiant]);
                $student_info = $student->fetch(PDO::FETCH_ASSOC);

                $_SESSION['flash'] = [
                    'type' => 'success',
                    'msg'  => "L'inscription de <strong>\"" . htmlspecialchars($student_info['prenom'] . ' ' . $student_info['nom']) . "\"</strong> a été mise à jour avec succès !"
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

// Récupérer les infos de l'étudiant et la filière actuelle pour l'affichage
$student_stmt = $db->prepare("SELECT prenom, nom FROM etudiant WHERE id = :id");
$student_stmt->execute(['id' => $inscription['id_etudiant']]);
$student_info = $student_stmt->fetch(PDO::FETCH_ASSOC);

$filiere_stmt = $db->prepare("SELECT code, nom FROM filieres WHERE id = :id");
$filiere_stmt->execute(['id' => $inscription['id_filiere']]);
$filiere_info = $filiere_stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier l'inscription — Faucon</title>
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
        <h1>Modifier l'inscription</h1>
        <p>Mettez à jour les informations de cette inscription.</p>
        <div class="current-info">
            <span><?php echo htmlspecialchars($student_info['prenom'] . ' ' . $student_info['nom']); ?></span>
            <span class="tag"><?php echo htmlspecialchars($filiere_info['code']); ?></span>
        </div>
    </div>

    <!-- ── Corps ── -->
    <div class="card-body">
        <form method="POST" action="" id="editForm" novalidate>

            <!-- Étudiant -->
            <div class="field">
                <div class="field-label">
                    Étudiant <span class="req">*</span>
                </div>
                <div class="field-input-wrap">
                    <select id="id_etudiant" name="id_etudiant" required>
                        <option value="">-- Sélectionner un étudiant --</option>
                        <?php foreach ($etudiants as $e): ?>
                        <option value="<?php echo (int)$e['id']; ?>" <?php echo $id_etudiant_value == $e['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($e['prenom'] . ' ' . $e['nom']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- Filière -->
            <div class="field">
                <div class="field-label">
                    Filière <span class="req">*</span>
                </div>
                <div class="field-input-wrap">
                    <select id="id_filiere" name="id_filiere" required>
                        <option value="">-- Sélectionner une filière --</option>
                        <?php foreach ($filieres as $f): ?>
                        <option value="<?php echo (int)$f['id']; ?>" <?php echo $id_filiere_value == $f['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($f['code'] . ' - ' . $f['nom']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- École -->
            <div class="field">
                <div class="field-label">
                    École <span class="req">*</span>
                </div>
                <div class="field-input-wrap">
                    <select id="id_ecole" name="id_ecole" required>
                        <option value="">-- Sélectionner une école --</option>
                        <?php foreach ($ecoles as $ec): ?>
                        <option value="<?php echo (int)$ec['idecole']; ?>" <?php echo $id_ecole_value == $ec['idecole'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($ec['intitule']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- Date -->
            <div class="field">
                <div class="field-label">
                    Date d'inscription <span class="req">*</span>
                </div>
                <div class="field-input-wrap">
                    <input type="date"
                           id="date"
                           name="date"
                           value="<?php echo $date_value; ?>"
                           required>
                </div>
            </div>

            <!-- Montant -->
            <div class="field">
                <div class="field-label">
                    Montant <span class="req">*</span>
                    <span class="hint">— En euros</span>
                </div>
                <div class="field-input-wrap">
                    <input type="number"
                           id="montant"
                           name="montant"
                           step="0.01"
                           min="0"
                           placeholder="ex : 500.00"
                           value="<?php echo $montant_value; ?>"
                           required>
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
