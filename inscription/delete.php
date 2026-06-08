<?php
/* ============================================================
   inscription/delete.php — Faucon · Supprimer une inscription
   ============================================================ */

session_start();
require_once __DIR__ . '/../connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['supprimer'])) {

    $id = intval($_POST['id'] ?? 0);

    if ($id > 0) {
        try {
            // Récupérer les infos pour le message flash
            $sel = $db->prepare("SELECT i.id, e.prenom, e.nom FROM inscription i
                                 JOIN etudiant e ON i.id_etudiant = e.id
                                 WHERE i.id = :id");
            $sel->execute(['id' => $id]);
            $inscription = $sel->fetch(PDO::FETCH_ASSOC);

            if ($inscription) {
                $del = $db->prepare("DELETE FROM inscription WHERE id = :id");
                $del->execute(['id' => $id]);

                $_SESSION['flash'] = [
                    'type' => 'success',
                    'msg'  => "L'inscription de <strong>\"" . htmlspecialchars($inscription['prenom'] . ' ' . $inscription['nom']) . "\"</strong> a été supprimée avec succès."
                ];
            } else {
                $_SESSION['flash'] = [
                    'type' => 'error',
                    'msg'  => "Inscription introuvable."
                ];
            }
        } catch (PDOException $e) {
            $_SESSION['flash'] = [
                'type' => 'error',
                'msg'  => "Erreur lors de la suppression : " . $e->getMessage()
            ];
        }
    } else {
        $_SESSION['flash'] = [
            'type' => 'error',
            'msg'  => "Identifiant invalide."
        ];
    }
}

header('Location: index.php');
exit;
