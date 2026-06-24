<?php
session_start();
require_once '../includes/db.php'; 

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['mot_de_passe'] ?? '';

    if (empty($login) || empty($password)) {
        $_SESSION['login_error'] = "Login et mot de passe requis.";
        header("Location: login.php");
        exit;
    }

    try {
        $stmt = $pdo->prepare("SELECT id_admin, mot_de_passe, nom_complet FROM admin WHERE login = ?");
        $stmt->execute([$login]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($admin && password_verify($password, $admin['mot_de_passe'])) {
            $_SESSION['admin_id'] = $admin['id_admin'];
            $_SESSION['admin_nom'] = $admin['nom_complet'] ?: $admin['login'];
            header("Location: dashboard.php");
            exit;
        } else {
            $_SESSION['login_error'] = "Identifiants incorrects.";
            header("Location: login.php");
            exit;
        }
    } catch (PDOException $e) {
        $_SESSION['login_error'] = "Erreur de base de données. Contactez l'administrateur.";
        
        header("Location: login.php");
        exit;
    }
} else {
    header("Location: login.php");
    exit;
}
?>