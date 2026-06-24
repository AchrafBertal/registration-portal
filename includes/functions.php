<?php

function handle_file_upload_secure(
    $file_input_name,
    $cin_for_filename,
    $sub_folder_name_for_server = ''
) {

    global $allowed_extensions;


    if (empty($allowed_extensions)) {
        $allowed_extensions = ['pdf', 'jpg', 'jpeg', 'png']; 
        error_log("Attention: \$allowed_extensions n'était pas défini globalement, utilisation de la valeur par défaut dans handle_file_upload_secure.");
    }

    if (!defined('PROJECT_SERVER_ROOT') || !defined('MAX_FILE_SIZE')) {
        error_log("Erreur critique: PROJECT_SERVER_ROOT ou MAX_FILE_SIZE n'est pas défini.");
        return ['error' => "Erreur de configuration serveur (code: REQUIRED_CONSTANTS_MISSING)."];
    }

    $main_upload_dir_on_server = rtrim(PROJECT_SERVER_ROOT, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR;

    $upload_destination_folder_on_server = $main_upload_dir_on_server;

    if (!empty($sub_folder_name_for_server)) {
        $safe_sub_folder_name = basename(preg_replace('/[^A-Za-z0-9_-]/', '_', $sub_folder_name_for_server));
        $upload_destination_folder_on_server .= $safe_sub_folder_name . DIRECTORY_SEPARATOR;
    }

    if (!is_dir($upload_destination_folder_on_server)) {
        if (!@mkdir($upload_destination_folder_on_server, 0755, true)) {
            if (!is_dir($upload_destination_folder_on_server)) {
                 error_log("Échec de la création du dossier d'upload : " . $upload_destination_folder_on_server . " Erreur: " . print_r(error_get_last(), true));
                 return ['error' => "Erreur serveur : Impossible de préparer le stockage (dossier) pour '{$file_input_name}'."];
            }
        }
    }
    if (!is_writable($upload_destination_folder_on_server)) {
        error_log("Le dossier d'upload n'est pas accessible en écriture : " . $upload_destination_folder_on_server);
        return ['error' => "Erreur serveur : Accès refusé au stockage (dossier) pour '{$file_input_name}'."];
    }

    if (isset($_FILES[$file_input_name]) && $_FILES[$file_input_name]['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES[$file_input_name];
        $original_filename = basename($file['name']);
        $file_extension = strtolower(pathinfo($original_filename, PATHINFO_EXTENSION));

        if ($file['size'] > MAX_FILE_SIZE) {
            return ['error' => "Le fichier '{$original_filename}' est trop volumineux (Max " . (MAX_FILE_SIZE / 1024 / 1024) . "Mo)."];
        }
        if (!in_array($file_extension, $allowed_extensions)) {
            return ['error' => "Type de fichier non autorisé pour '{$original_filename}'. Uniquement " . implode(', ', $allowed_extensions) . "."];
        }

        $new_filename = $cin_for_filename . "_" . $file_input_name . "_" . uniqid('', true) . "." . $file_extension;
        $target_path_on_server = $upload_destination_folder_on_server . $new_filename;

        $path_for_db = 'uploads/' . ($sub_folder_name_for_server ? $safe_sub_folder_name . '/' : '') . $new_filename;

        if (move_uploaded_file($file['tmp_name'], $target_path_on_server)) {
            return ['success' => $path_for_db];
        } else {
            $php_errormsg = error_get_last()['message'] ?? 'Erreur inconnue lors de move_uploaded_file';
            error_log("move_uploaded_file a échoué pour '{$file['tmp_name']}' vers '{$target_path_on_server}'. Erreur PHP: " . $php_errormsg);
            return ['error' => "Erreur lors du déplacement du fichier téléversé '{$original_filename}'. Vérifiez les permissions du dossier '{$upload_destination_folder_on_server}' et l'espace disque."];
        }
    } elseif (isset($_FILES[$file_input_name])) {
        $upload_errors = [
            UPLOAD_ERR_INI_SIZE   => "Le fichier excède la taille maximale autorisée par la configuration du serveur.",
            UPLOAD_ERR_FORM_SIZE  => "Le fichier excède la taille maximale spécifiée dans le formulaire HTML.",
            UPLOAD_ERR_PARTIAL    => "Le fichier n'a été que partiellement téléversé.",
            UPLOAD_ERR_NO_FILE    => "Aucun fichier n'a été téléversé pour ce champ.",
            UPLOAD_ERR_NO_TMP_DIR => "Dossier temporaire manquant sur le serveur.",
            UPLOAD_ERR_CANT_WRITE => "Impossible d'écrire le fichier sur le disque du serveur.",
            UPLOAD_ERR_EXTENSION  => "Une extension PHP a arrêté le téléversement du fichier.",
        ];
        $error_code = $_FILES[$file_input_name]['error'];
        if ($error_code !== UPLOAD_ERR_NO_FILE) {
            $error_message_php = $upload_errors[$error_code] ?? "Erreur d'upload inconnue (code: {$error_code}).";
            return ['error' => "Erreur pour le fichier '" . ($_FILES[$file_input_name]['name'] ?: $file_input_name) . "': " . $error_message_php];
        }

    }
    return ['error' => "Le fichier pour '{$file_input_name}' est manquant ou n'a pas été correctement soumis."];
}



function display_form_error($field_name, $errors_array) {
    if (isset($errors_array[$field_name])) {
        echo '<span class="field-error-message" style="color:red; font-size:0.9em; display:block; margin-top:2px;">' . htmlspecialchars($errors_array[$field_name]) . '</span>';
    }
}
?>