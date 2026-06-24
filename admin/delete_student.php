<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}
require_once '../includes/db.php';

if (isset($_GET['id'])) {
    $id_etudiant = filter_var($_GET['id'], FILTER_VALIDATE_INT);

    if ($id_etudiant) {
        try {
            $stmt_files = $pdo->prepare("SELECT path_copie_bac, path_releves_notes, path_copie_cin FROM etudiants WHERE id_etudiant = ?");
            $stmt_files->execute([$id_etudiant]);
            $paths = $stmt_files->fetch(PDO::FETCH_ASSOC);

            if ($paths) {
                if ($paths['path_copie_bac'] && file_exists($paths['path_copie_bac'])) unlink($paths['path_copie_bac']);
                if ($paths['path_releves_notes'] && file_exists($paths['path_releves_notes'])) unlink($paths['path_releves_notes']);
                if ($paths['path_copie_cin'] && file_exists($paths['path_copie_cin'])) unlink($paths['path_copie_cin']);
            }

            $stmt_delete = $pdo->prepare("DELETE FROM etudiants WHERE id_etudiant = ?");
            $stmt_delete->execute([$id_etudiant]);

            if ($stmt_delete->rowCount() > 0) {
                $_SESSION['admin_message'] = "Étudiant (ID: $id_etudiant) supprimé avec succès.";
            } else {
                $_SESSION['admin_error'] = "Étudiant (ID: $id_etudiant) non trouvé ou déjà supprimé.";
            }

        } catch (PDOException $e) {
            $_SESSION['admin_error'] = "Erreur lors de la suppression : " . $e->getMessage();
        }
    } else {
        $_SESSION['admin_error'] = "ID d'étudiant invalide.";
    }
} else {
    $_SESSION['admin_error'] = "Aucun ID d'étudiant fourni pour la suppression.";
}

header("Location: dashboard.php");
exit;
?>