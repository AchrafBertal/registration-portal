<?php
session_start(); 
require_once 'includes/db.php'; 

$search_cin = '';
$search_massar = '';
$student_status = null;
$error_message = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $search_cin = trim($_POST['cin'] ?? '');
    $search_massar = trim($_POST['code_massar'] ?? '');
    if (empty($search_cin)) {
        $error_message = "Veuillez saisir votre numéro CIN.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT nom, prenom, statut_inscription, motif_statut, date_mise_a_jour_statut FROM etudiants WHERE cin = ?");
            $stmt->execute([$search_cin]);
            $student_status = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$student_status) {
                $error_message = "Aucune inscription trouvée pour ce numéro CIN. Veuillez vérifier les informations saisies.";
            }
        } catch (PDOException $e) {
            error_log("Erreur vérification statut: " . $e->getMessage());
            $error_message = "Une erreur technique est survenue. Veuillez réessayer plus tard.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Vérifier le Statut de l'Inscription</title>
    <link rel="stylesheet" href="./verifier_statut.css">
</head>
<body>
    <div class="container">
        <h1>Vérifier le Statut de Votre Inscription</h1>

        <?php if ($error_message): ?>
            <p class="error-message"><?php echo htmlspecialchars($error_message); ?></p>
        <?php endif; ?>

        <form action="verifier_statut.php" method="POST">
            <div>
                <label for="cin">Numéro CIN :</label>
                <input type="text" id="cin" name="cin" value="<?php echo htmlspecialchars($search_cin); ?>" required>
            </div>
            
            
            <button type="submit">Vérifier</button>
        </form>

        <?php if ($student_status && !$error_message): ?>
            <div class="status-info status-<?php echo htmlspecialchars(strtolower(str_replace(' ', '_', $student_status['statut_inscription']))); ?>">
                <h2>Résultat pour <?php echo htmlspecialchars($student_status['prenom'] . ' ' . $student_status['nom']); ?></h2>
                <p><strong>Statut de votre inscription :</strong>
                    <?php
                        $statut_display = ucfirst(str_replace('_', ' ', $student_status['statut_inscription']));
                        echo htmlspecialchars($statut_display);
                    ?>
                </p>
                <?php if ($student_status['statut_inscription'] === 'rejete' && !empty($student_status['motif_statut'])): ?>
                    <p><strong>Motif :</strong> <?php echo nl2br(htmlspecialchars($student_status['motif_statut'])); ?></p>
                <?php endif; ?>
                <?php if (!empty($student_status['date_mise_a_jour_statut'])): ?>
                    <p><small>Dernière mise à jour le : <?php echo htmlspecialchars(date('d/m/Y à H:i', strtotime($student_status['date_mise_a_jour_statut']))); ?></small></p>
                <?php endif; ?>
                 <?php if ($student_status['statut_inscription'] === 'valide'): ?>
                    <p>Félicitations ! Votre inscription a été validée. Vous recevrez prochainement plus d'informations.</p>
                <?php elseif ($student_status['statut_inscription'] === 'en_attente'): ?>
                    <p>Votre inscription est en cours de traitement. Veuillez vérifier ultérieurement.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>