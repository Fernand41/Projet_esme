<?php

session_start();
require_once __DIR__ . '/../connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['supprimer'])) {

    $id = intval($_POST['id'] ?? 0);

    if ($id > 0) {
        try {
            // Récupérer le nom pour le message flash
            $sel = $db->prepare("SELECT nom FROM enseignants WHERE idens = :id");
            $sel->execute(['id' => $id]);
            $filiere = $sel->fetch(PDO::FETCH_ASSOC);

            if ($filiere) {
                $del = $db->prepare("DELETE FROM enseignants WHERE idens = :id");
                $del->execute(['id' => $id]);

                $_SESSION['flash'] = [
                    'type' => 'success',
                    'msg'  => "L'enseignant <strong>\"{$filiere['nom']}\"</strong> a été supprimé avec succès."
                ];
            } else {
                $_SESSION['flash'] = [
                    'type' => 'error',
                    'msg'  => "Enseignant introuvable."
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