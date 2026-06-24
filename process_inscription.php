
<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/functions.php';

if (!defined('PROJECT_SERVER_ROOT')) {
    define('PROJECT_SERVER_ROOT', rtrim(__DIR__, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR);
}
if (!defined('MAX_FILE_SIZE')) {
    define('MAX_FILE_SIZE', 2 * 1024 * 1024);
}
$allowed_extensions = ['pdf', 'jpg', 'jpeg', 'png'];


if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $errors = [];
    $_SESSION['form_data'] = $_POST;

    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
    $telephone = trim($_POST['telephone'] ?? '');
    $cin = strtoupper(trim($_POST['cin'] ?? ''));
    $code_massar = strtoupper(trim($_POST['code_massar'] ?? ''));
    $ville = trim($_POST['ville'] ?? '');
    $academie = trim($_POST['academie'] ?? '');

    $note_math_str = str_replace(',', '.', $_POST['note_math'] ?? '');
    $note_physique_str = str_replace(',', '.', $_POST['note_physique'] ?? '');
    $note_francais_str = str_replace(',', '.', $_POST['note_francais'] ?? '');

    $note_math = filter_var($note_math_str, FILTER_VALIDATE_FLOAT, ["options" => ["min_range" => 0, "max_range" => 20]]);
    $note_physique = filter_var($note_physique_str, FILTER_VALIDATE_FLOAT, ["options" => ["min_range" => 0, "max_range" => 20]]);
    $note_francais = filter_var($note_francais_str, FILTER_VALIDATE_FLOAT, ["options" => ["min_range" => 0, "max_range" => 20]]);

    if (empty($nom)) $errors['nom'] = "Le nom est obligatoire.";
    if (empty($prenom)) $errors['prenom'] = "Le prénom est obligatoire.";
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = "L'adresse email est invalide.";

    if (empty($cin)) {
        $errors['cin'] = "Le CIN est obligatoire.";
    } elseif (!preg_match('/^(?=.*[A-Za-z])(?=.*\d)[A-Za-z\d]{6,}$/', $cin)) {
        $errors['cin'] = "Format CIN incorrect (Ex: A123456, min 6 caractères avec lettres et chiffres).";
    }

    if (empty($code_massar)) {
        $errors['code_massar'] = "Le code Massar est obligatoire.";
    } elseif (!preg_match('/^[A-Z]\d{9}$/i', $code_massar)) {
        $errors['code_massar'] = "Format Code Massar incorrect (Ex: E123456789).";
    }

    if (empty($ville)) $errors['ville'] = "La ville est obligatoire.";
    if (empty($academie)) $errors['academie'] = "L'académie est obligatoire.";

    if ($note_math === false) $errors['note_math'] = "Note de Mathématiques invalide (0-20, ex: 14.5).";
    if ($note_physique === false) $errors['note_physique'] = "Note de Physique invalide (0-20, ex: 15.75).";
    if ($note_francais === false) $errors['note_francais'] = "Note de Français invalide (0-20, ex: 12).";

    if (empty($errors)) {
        try {
            $stmt_check_email = $pdo->prepare("SELECT id_etudiant FROM etudiants WHERE email = :email");
            $stmt_check_email->execute([':email' => $email]);
            if ($stmt_check_email->fetch()) $errors['email'] = "Cette adresse email est déjà utilisée.";

            $stmt_check_cin = $pdo->prepare("SELECT id_etudiant FROM etudiants WHERE cin = :cin");
            $stmt_check_cin->execute([':cin' => $cin]);
            if ($stmt_check_cin->fetch()) $errors['cin'] = "Ce numéro CIN est déjà utilisé.";

            $stmt_check_massar = $pdo->prepare("SELECT id_etudiant FROM etudiants WHERE code_massar = :code_massar");
            $stmt_check_massar->execute([':code_massar' => $code_massar]);
            if ($stmt_check_massar->fetch()) $errors['code_massar'] = "Ce code Massar est déjà utilisé.";
        } catch (PDOException $e) {
            error_log("Erreur vérification unicité: " . $e->getMessage());
            $errors['db_check'] = "Erreur lors de la vérification des données existantes.";
        }
    }

    $path_copie_bac = null;
    $path_releves_notes = null;
    $path_copie_cin_doc = null;

    if (empty($errors) && !empty($cin) && preg_match('/^(?=.*[A-Za-z])(?=.*\d)[A-Za-z\d]{6,}$/', $cin)) {
        $candidate_folder_name_for_uploads = $cin; 

        $upload_bac_result = handle_file_upload_secure('copie_bac', $cin, $candidate_folder_name_for_uploads);
        if (isset($upload_bac_result['error']))
         $errors['copie_bac'] = $upload_bac_result['error'];
        else
         $path_copie_bac = $upload_bac_result['success'];

        if (empty($errors['copie_bac'])) {
            $upload_releves_result = handle_file_upload_secure('releves_notes', $cin, $candidate_folder_name_for_uploads);
            if (isset($upload_releves_result['error'])) $errors['releves_notes'] = $upload_releves_result['error'];
            else $path_releves_notes = $upload_releves_result['success'];
        }

        if (empty($errors['copie_bac']) && empty($errors['releves_notes'])) {
            $upload_cin_file_result = handle_file_upload_secure('copie_cin', $cin, $candidate_folder_name_for_uploads);
            if (isset($upload_cin_file_result['error'])) $errors['copie_cin'] = $upload_cin_file_result['error'];
            else $path_copie_cin_doc = $upload_cin_file_result['success'];
        }
    } elseif (empty($cin) || !preg_match('/^(?=.*[A-Za-z])(?=.*\d)[A-Za-z\d]{6,}$/', $cin)) {
        if (isset($_FILES['copie_bac']) && $_FILES['copie_bac']['error'] != UPLOAD_ERR_NO_FILE && !empty($_FILES['copie_bac']['name'])) $errors['copie_bac'] = "Le CIN doit être valide pour téléverser la copie du BAC.";
        if (isset($_FILES['releves_notes']) && $_FILES['releves_notes']['error'] != UPLOAD_ERR_NO_FILE && !empty($_FILES['releves_notes']['name'])) $errors['releves_notes'] = "Le CIN doit être valide pour téléverser les relevés de notes.";
        if (isset($_FILES['copie_cin']) && $_FILES['copie_cin']['error'] != UPLOAD_ERR_NO_FILE && !empty($_FILES['copie_cin']['name'])) $errors['copie_cin'] = "Le CIN doit être valide pour téléverser la copie du CIN.";
    }


    if (empty($errors)) {
        $moyenne_nationale = ($note_math !== false && $note_physique !== false) ? (($note_math + $note_physique) / 2) : null;
        $moyenne_regionale = ($note_math !== false && $note_physique !== false && $note_francais !== false) ? (($note_math + $note_physique + $note_francais) / 3) : null;
        $statut_inscription_default = 'en_attente';

        try {
            $sql = "INSERT INTO etudiants (nom, prenom, email, telephone, cin, code_massar, ville, academie, 
                                          note_math, note_physique, note_francais, 
                                          moyenne_nationale, moyenne_regionale,
                                          path_copie_bac, path_releves_notes, path_copie_cin,
                                          statut_inscription, date_inscription)
                    VALUES (:nom, :prenom, :email, :telephone, :cin, :code_massar, :ville, :academie,
                            :note_math, :note_physique, :note_francais,
                            :moyenne_nationale, :moyenne_regionale,
                            :path_copie_bac, :path_releves_notes, :path_copie_cin_col,
                            :statut_inscription, NOW())";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':nom' => $nom, ':prenom' => $prenom, ':email' => $email, ':telephone' => $telephone,
                ':cin' => $cin, ':code_massar' => $code_massar, ':ville' => $ville, ':academie' => $academie,
                ':note_math' => $note_math, ':note_physique' => $note_physique, ':note_francais' => $note_francais,
                ':moyenne_nationale' => $moyenne_nationale, ':moyenne_regionale' => $moyenne_regionale,
                ':path_copie_bac' => $path_copie_bac,
                ':path_releves_notes' => $path_releves_notes,
                ':path_copie_cin_col' => $path_copie_cin_doc, 
                ':statut_inscription' => $statut_inscription_default
            ]);

            $last_id = $pdo->lastInsertId();
            unset($_SESSION['form_data']);
            $_SESSION['success_message'] = "Inscription réussie! vous pouvez vérifier le statut de votre inscription.";

            header("Location: index.php");
            exit;

        } catch (PDOException $e) {
            error_log("Erreur SQL lors de l'inscription: " . $e->getMessage());
            if ($path_copie_bac && file_exists(PROJECT_SERVER_ROOT . $path_copie_bac)) {
                unlink(PROJECT_SERVER_ROOT . $path_copie_bac);
            }
            if ($path_releves_notes && file_exists(PROJECT_SERVER_ROOT . $path_releves_notes)) {
                unlink(PROJECT_SERVER_ROOT . $path_releves_notes);
            }
            if ($path_copie_cin_doc && file_exists(PROJECT_SERVER_ROOT . $path_copie_cin_doc)) {
                unlink(PROJECT_SERVER_ROOT . $path_copie_cin_doc);
            }

            $_SESSION['error_message'] = "Une erreur technique est survenue lors de l'inscription. Veuillez réessayer.";
            header("Location: index.php");
            exit;
        }
    } else {
        $_SESSION['error_message'] = "Veuillez corriger les erreurs suivantes:";
        $_SESSION['form_errors'] = $errors;
        header("Location: index.php");
        exit;
    }
} else {
    header("Location: index.php");
    exit;
}
?>