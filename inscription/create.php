<?php
/* ============================================================
   inscription/create.php — Faucon · Créer une inscription
   ============================================================ */

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../php_errors.log');

session_start();
require_once __DIR__ . '/../connect.php';

// ── Charger les données pour les listes déroulantes ──────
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

// ── Variables de formulaire ──────────────────────────────────
$id_etudiant_value = '';
$id_filiere_value  = '';
$id_ecole_value    = '';
$date_value        = '';
$montant_value     = '';
$form_error        = '';
$form_success      = '';

// ── Traitement POST ──────────────────────────────────────────
if (isset($_POST['enregistrer'])) {

    $id_etudiant = intval($_POST['id_etudiant'] ?? 0);
    $id_filiere  = intval($_POST['id_filiere']  ?? 0);
    $id_ecole    = intval($_POST['id_ecole']    ?? 0);
    $date        = trim($_POST['date']          ?? '');
    $montant     = trim($_POST['montant']       ?? '');

    // Conservation des valeurs saisies
    $id_etudiant_value = $id_etudiant;
    $id_filiere_value  = $id_filiere;
    $id_ecole_value    = $id_ecole;
    $date_value        = htmlspecialchars($date);
    $montant_value     = htmlspecialchars($montant);

    // Validation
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
        // Vérifier que la date est valide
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
            // Vérifier que l'étudiant n'est pas déjà inscrit dans cette école/filière
            $check = $db->prepare("SELECT COUNT(*) FROM inscription 
                                   WHERE id_etudiant = :id_etudiant 
                                   AND id_filiere = :id_filiere 
                                   AND id_ecole = :id_ecole");
            $check->execute([
                'id_etudiant' => $id_etudiant,
                'id_filiere' => $id_filiere,
                'id_ecole' => $id_ecole
            ]);

            if ($check->fetchColumn() > 0) {
                $form_error = "Cet étudiant est déjà inscrit dans cette filière et école.";
            } else {
                // Insertion
                $stmt = $db->prepare("INSERT INTO inscription (id_etudiant, id_filiere, id_ecole, date, montant) 
                                      VALUES (:id_etudiant, :id_filiere, :id_ecole, :date, :montant)");
                $stmt->execute([
                    'id_etudiant' => $id_etudiant,
                    'id_filiere' => $id_filiere,
                    'id_ecole' => $id_ecole,
                    'date' => $date,
                    'montant' => $montant
                ]);

                // Récupérer le nom de l'étudiant pour le message
                $student = $db->prepare("SELECT nom, prenom FROM etudiant WHERE id = :id");
                $student->execute(['id' => $id_etudiant]);
                $student_info = $student->fetch(PDO::FETCH_ASSOC);

                $form_success = "L'inscription de <strong>\"" . htmlspecialchars($student_info['prenom'] . ' ' . $student_info['nom']) . "\"</strong> a été créée avec succès !";

                // Vider les champs
                $id_etudiant_value = '';
                $id_filiere_value  = '';
                $id_ecole_value    = '';
                $date_value        = '';
                $montant_value     = '';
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
    <title>Créer une inscription — Faucon</title>
    <link rel="stylesheet" href="../css/create.css">
</head>
<body>

<div class="card">

    <!-- ── En-tête ─────────────────────────────────────────── -->
    <div class="card-head">
        <h1>Créer une inscription</h1>
        <p>Enregistrez un nouvel étudiant dans une filière et une école.</p>
    </div>

    <!-- ── Corps ───────────────────────────────────────────── -->
    <div class="card-body">
        <form method="POST" action="" id="inscriptionForm" novalidate>

            <!-- Champ ÉTUDIANT -->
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

            <!-- Champ FILIÈRE -->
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

            <!-- Champ ÉCOLE -->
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

            <!-- Champ DATE -->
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

            <!-- Champ MONTANT -->
            <div class="field">
                <div class="field-label">
                    Montant <span class="req">*</span>
                    <span class="hint">— En fcfa</span>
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

            <!-- ── Messages feedback (PHP) ─────────────────── -->
            <?php if ($form_error): ?>
                <div class="msg msg-error" id="feedbackMsg">
                    <span class="msg-icon"></span>
                    <span class="msg-text"><?php echo $form_error; ?></span>
                    <span class="msg-close" onclick="this.parentElement.remove()">×</span>
                </div>
            <?php endif; ?>

            <?php if ($form_success): ?>
                <div class="msg msg-success" id="feedbackMsg">
                    <span class="msg-icon"></span>
                    <span class="msg-text"><?php echo $form_success; ?></span>
                    <span class="msg-close" onclick="this.parentElement.remove()">×</span>
                </div>
            <?php endif; ?>

            <!-- ── Boutons d'action ─────────────────────────── -->
            <div class="actions">
                <button type="button"
                        class="btn btn-cancel"
                        onclick="window.location.href='index.php'">
                    Annuler
                </button>

                <button type="submit" name="enregistrer" class="btn btn-save">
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

<script src="../js/create.js"></script>
</body>
</html>
