<?php
require_once '../includes/db.php';

$login = $_ENV['ADMIN_LOGIN'] ?? '';
$password = $_ENV['ADMIN_PASSWORD'] ?? '';
$nom_complet = $_ENV['ADMIN_NOM_COMPLET'] ?? 'Admin';

$hashed_password = password_hash($password, PASSWORD_DEFAULT);

try {
    $stmt_check = $pdo->prepare("SELECT id_admin FROM admin WHERE login = ?");
    $stmt_check->execute([$login]);

    if ($stmt_check->fetch()) {
        echo "L'administrateur avec le login '" . htmlspecialchars($login) . "' existe déjà dans la base de données.";
    } else {
        $sql = "INSERT INTO admin (login, mot_de_passe, nom_complet) VALUES (?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$login, $hashed_password, $nom_complet]);

        echo "Le compte administrateur a été créé avec succès !<br>";
        echo "Login (nom d'utilisateur) : " . htmlspecialchars($login) . "<br>";
        echo "Mot de passe (le mot de passe original avant le hash) : " . htmlspecialchars($password) . "<br>";
        echo "<strong style='color:red; font-size:1.2em;'>!!! Supprimez immédiatement ce fichier (le fichier de création de l'administrateur) du serveur !!!</strong>";
    }
} catch (PDOException $e) {
    die("Une erreur s'est produite lors de la création du compte administrateur : " . $e->getMessage());
}
?>