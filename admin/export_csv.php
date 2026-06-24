<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}
require_once '../includes/db.php'; 

$search_term = $_GET['search'] ?? ''; 
$sql = "SELECT cin, note_math, note_physique, note_francais, moyenne_nationale, moyenne_regionale, nom, prenom, email 
        FROM etudiants";
$params = [];

if (!empty($search_term)) {

    $sql .= " WHERE nom LIKE ? OR prenom LIKE ? OR email LIKE ? OR cin LIKE ? OR ville LIKE ?";
    $params[] = "%$search_term%";
    $params[] = "%$search_term%";
    $params[] = "%$search_term%";
    $params[] = "%$search_term%";
    $params[] = "%$search_term%";
}

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $etudiants = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $filename = "export_etudiants_" . date('Y-m-d_H-i-s') . ".csv";

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $output = fopen('php://output', 'w');

    fwrite($output, "\xEF\xBB\xBF"); 
    fputcsv($output, ['Nom', 'Prénom', 'Email','CIN', 'Note Math', 'Note Physique', 'Note Francais', 'Moyenne Nationale', 'Moyenne Regionale']);

    if (empty($etudiants)) {
    } else {
        foreach ($etudiants as $etudiant) {
            fputcsv($output, [
                $etudiant['nom'],
                $etudiant['prenom'], 
                $etudiant['email'] ,
                $etudiant['cin'],
                $etudiant['note_math'],
                $etudiant['note_physique'],
                $etudiant['note_francais'],
                $etudiant['moyenne_nationale'],
                $etudiant['moyenne_regionale']
            ]);
        }
    }
    fclose($output);
    exit;

} catch (PDOException $e) {
    $_SESSION['admin_error'] = "Erreur lors de la génération du CSV: " . $e->getMessage();
    header("Location: dashboard.php"); 
    exit;
}
?>