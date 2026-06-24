<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}
require_once '../includes/db.php';

$message_action = $_POST['action'] ?? null;
$message_id = $_POST['id_message'] ?? null;
$message_titre = $_POST['titre'] ?? '';
$message_contenu = $_POST['contenu'] ?? '';
$message_est_actif = isset($_POST['est_actif']) ? 1 : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($message_action === 'add' && !empty($message_titre) && !empty($message_contenu)) {
        $stmt = $pdo->prepare("INSERT INTO messages_accueil (titre, contenu, est_actif) VALUES (?, ?, ?)");
        $stmt->execute([$message_titre, $message_contenu, $message_est_actif]);
        $_SESSION['admin_message'] = "Message ajouté avec succès.";
    } elseif ($message_action === 'update' && !empty($message_id) && !empty($message_titre) && !empty($message_contenu)) {
        $stmt = $pdo->prepare("UPDATE messages_accueil SET titre = ?, contenu = ?, est_actif = ? WHERE id_message = ?");
        $stmt->execute([$message_titre, $message_contenu, $message_est_actif, $message_id]);
        $_SESSION['admin_message'] = "Message mis à jour avec succès.";
    } elseif ($message_action === 'delete' && !empty($message_id)) {
        $stmt = $pdo->prepare("DELETE FROM messages_accueil WHERE id_message = ?");
        $stmt->execute([$message_id]);
        $_SESSION['admin_message'] = "Message supprimé avec succès.";
    }
    header("Location: manage_messages.php"); 
    exit;
}

$stmt_messages = $pdo->query("SELECT * FROM messages_accueil ORDER BY date_publication DESC");
$messages = $stmt_messages->fetchAll(PDO::FETCH_ASSOC);

$edit_message = null;
if (isset($_GET['edit_id'])) {
    $edit_id = filter_var($_GET['edit_id'], FILTER_VALIDATE_INT);
    $stmt_edit = $pdo->prepare("SELECT * FROM messages_accueil WHERE id_message = ?");
    $stmt_edit->execute([$edit_id]);
    $edit_message = $stmt_edit->fetch(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gérer les Messages d'Accueil</title>
    <link rel="stylesheet" href="./manage_messages.css">
</head>
<body>
    <div class="navbar">
        <div>Gestion des Messages d'Accueil</div>
        <div>
            <a href="dashboard.php">Tableau de Bord</a>
            <a href="logout.php">Déconnexion</a>
        </div>
    </div>
    <div class="container">
        <h1><?php echo $edit_message ? 'Modifier le Message' : 'Ajouter un Nouveau Message'; ?></h1>

        <?php if (isset($_SESSION['admin_message'])): ?>
            <p style="color: green;"><?php echo $_SESSION['admin_message']; unset($_SESSION['admin_message']); ?></p>
        <?php endif; ?>

        <form class="message_form" method="POST" action="manage_messages.php">
            <input type="hidden" name="action" value="<?php echo $edit_message ? 'update' : 'add'; ?>">
            <?php if ($edit_message): ?>
                <input type="hidden" name="id_message" value="<?php echo $edit_message['id_message']; ?>">
            <?php endif; ?>

            <label for="titre">Titre:</label>
            <input type="text" id="titre" name="titre" value="<?php echo htmlspecialchars($edit_message['titre'] ?? ''); ?>" required>

            <label for="contenu">Contenu:</label>
            <textarea id="contenu" name="contenu" required><?php echo htmlspecialchars($edit_message['contenu'] ?? ''); ?></textarea>

            <label for="est_actif">
                <input type="checkbox" id="est_actif" name="est_actif" value="1" <?php echo (isset($edit_message['est_actif']) && $edit_message['est_actif']) || !isset($edit_message) ? 'checked' : ''; ?>>
                Afficher ce message sur la page d'accueil
            </label>
            <br><br>
            <button type="submit"><?php echo $edit_message ? 'Mettre à jour' : 'Ajouter le Message'; ?></button>
            <?php if ($edit_message): ?>
                <a href="manage_messages.php" style="margin-left:10px;">Annuler l'édition</a>
            <?php endif; ?>
        </form>

        <h2>Messages Existants</h2>
        <div class="message-list">
            <table>
                <thead>
                    <tr>
                        <th>Titre</th>
                        <th>Statut</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($messages as $msg): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($msg['titre']); ?></td>
                        <td><?php echo $msg['est_actif'] ? 'Actif' : 'Inactif'; ?></td>
                        <td><?php echo date('d/m/Y H:i', strtotime($msg['date_publication'])); ?></td>
                        <td>
                            <a href="manage_messages.php?edit_id=<?php echo $msg['id_message']; ?>" class="action-btn edit-btn">Modifier</a>
                            <form method="POST" action="manage_messages.php" style="display:inline;">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id_message" value="<?php echo $msg['id_message']; ?>">
                                <button type="submit" class="delete-btn" onclick="return confirm('Sûr de vouloir supprimer ce message ?');">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($messages)): ?>
                        <tr><td colspan="4">Aucun message pour le moment.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>