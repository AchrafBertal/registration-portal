<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}
require_once '../includes/db.php'; 

if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT) || (int)$_GET['id'] <= 0) {
    $_SESSION['admin_error'] = "ID étudiant non valide ou manquant.";
    header("Location: dashboard.php");
    exit;
}

$student_id = (int)$_GET['id'];
$student = null; 

try {
    $stmt = $pdo->prepare("SELECT * FROM etudiants WHERE id_etudiant = ?");
    $stmt->execute([$student_id]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$student) {
        $_SESSION['admin_error'] = "Aucun étudiant trouvé avec cet ID (" . $student_id . ").";
        header("Location: dashboard.php");
        exit;
    }
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération de l'étudiant (view_student ID: " . $student_id . "): " . $e->getMessage());
    $_SESSION['admin_error'] = "Une erreur est survenue lors de la récupération des données de l'étudiant.";
    header("Location: dashboard.php");
    exit;
}

define('PROJECT_SERVER_ROOT', dirname(__DIR__) . DIRECTORY_SEPARATOR); 

define('PROJECT_WEB_BASE_PATH', '/serrhini/'); 

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Détails de l'Inscription - <?php echo $student ? htmlspecialchars($student['prenom'] . ' ' . $student['nom']) : 'Étudiant Inconnu'; ?></title>
    <link rel="stylesheet" href="./view_student.css">
</head>
<body>
    <div class="navbar">
        <div>Détails Étudiant - <?php echo isset($_SESSION['admin_nom']) ? htmlspecialchars($_SESSION['admin_nom']) : 'Admin'; ?></div>
        <div>
            <a href="dashboard.php">Tableau de Bord</a>
            <a href="manage_messages.php">Gérer Messages</a>
            <a href="logout.php">Déconnexion</a>
        </div>
    </div>

    <div class="container">
        <?php if ($student):  ?>
            <h1>Détails de l'Inscription de <?php echo htmlspecialchars($student['prenom'] . ' ' . $student['nom']); ?></h1>

            <div class="student-details">
                <p><strong>ID Étudiant:</strong> <?php echo htmlspecialchars($student['id_etudiant']); ?></p>
                <p><strong>Nom Complet:</strong> <?php echo htmlspecialchars($student['nom'] . ' ' . $student['prenom']); ?></p>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($student['email']); ?></p>
                <p><strong>Téléphone:</strong> <?php echo htmlspecialchars($student['telephone'] ?: 'N/A'); ?></p>
                <p><strong>CIN:</strong> <?php echo htmlspecialchars($student['cin']); ?></p>
                <p><strong>Code Massar:</strong> <?php echo htmlspecialchars($student['code_massar'] ?: 'N/A'); ?></p>
                <p><strong>Ville:</strong> <?php echo htmlspecialchars($student['ville']); ?></p>
                <p><strong>Académie:</strong> <?php echo htmlspecialchars($student['academie']); ?></p>

                <h2 class="section-title">Notes et Moyennes</h2>
                <p><strong>Note Mathématiques:</strong> <?php echo htmlspecialchars(number_format((float)$student['note_math'], 2)); ?> / 20</p>
                <p><strong>Note Physique:</strong> <?php echo htmlspecialchars(number_format((float)$student['note_physique'], 2)); ?> / 20</p>
                <p><strong>Note Français:</strong> <?php echo htmlspecialchars(number_format((float)$student['note_francais'], 2)); ?> / 20</p>
                <p><strong>Moyenne Nationale (calculée):</strong> <?php echo htmlspecialchars(number_format((float)$student['moyenne_nationale'], 2)); ?> / 20</p>
                <p><strong>Moyenne Régionale (calculée):</strong> <?php echo htmlspecialchars(number_format((float)$student['moyenne_regionale'], 2)); ?> / 20</p>

                <h2 class="section-title">Statut et Dates</h2>
                <p><strong>Date d'Inscription:</strong> <?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($student['date_inscription']))); ?></p>
                <p><strong>Statut Actuel:</strong>
                    <?php
                    $status_text = !empty($student['statut_inscription']) ? $student['statut_inscription'] : 'inconnu';
                    $status_class = 'status-' . strtolower(str_replace(' ', '_', $status_text));
                    echo '<span class="status ' . htmlspecialchars($status_class) . '">' . htmlspecialchars(ucfirst(str_replace('_', ' ', $status_text))) . '</span>';
                    ?>
                </p>
                <?php if (!empty($student['motif_statut'])): ?>
                <p><strong>Motif du Statut:</strong> <?php echo nl2br(htmlspecialchars($student['motif_statut'])); ?></p>
                <?php endif; ?>
                <?php if (!empty($student['date_mise_a_jour_statut'])): ?>
                <p><strong>Dernière MàJ Statut:</strong> <?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($student['date_mise_a_jour_statut']))); ?></p>
                <?php endif; ?>

                <h2 class="section-title">Documents Soumis</h2>
                <?php
                function display_file_link($label, $db_path_column, $student_data) {
                    echo "<p><strong>" . htmlspecialchars($label) . ":</strong> ";
                    if (!empty($student_data[$db_path_column])) {
                        $webPath = PROJECT_WEB_BASE_PATH . ltrim($student_data[$db_path_column], '/'); 
                        $serverPath = PROJECT_SERVER_ROOT . $student_data[$db_path_column]; 


                        if (file_exists($serverPath)) {
                            $file_extension = strtoupper(pathinfo($serverPath, PATHINFO_EXTENSION));
                            echo '<a href="' . htmlspecialchars($webPath) . '" target="_blank" class="file-link">Voir/Télécharger (' . $file_extension . ')</a>';
                        } else {
                            echo '<span class="not-found-msg">Fichier introuvable sur le serveur.</span>';
                        }
                    } else {
                        echo '<span class="not-found-msg">Non soumis.</span>';
                    }
                    echo "</p>";
                }

                display_file_link('Copie du BAC', 'path_copie_bac', $student);
                display_file_link('Relevés de notes', 'path_releves_notes', $student);
                display_file_link('Copie CIN', 'path_copie_cin', $student);
                ?>
            </div>

            <a href="dashboard.php" class="back-link">Retour au Tableau de Bord</a>
        <?php else: ?>
            <p class="error-message">Les informations de l'étudiant n'ont pas pu être chargées.</p>
            <a href="dashboard.php" class="back-link">Retour au Tableau de Bord</a>
        <?php endif; ?>
    </div>
</body>
</html>