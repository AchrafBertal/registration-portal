<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once '../includes/db.php';
require_once '../includes/fpdf/fpdf.php';
require_once '../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

$page_error_message = $_SESSION['edit_error'] ?? null;
$page_success_message = $_SESSION['admin_message'] ?? $_SESSION['edit_success'] ?? null;
unset($_SESSION['edit_error'], $_SESSION['edit_success'], $_SESSION['admin_message']);

class PDF_Acceptance_Receipt extends FPDF {
    private $studentFullName;

    public function __construct($studentName, $orientation = 'P', $unit = 'mm', $size = 'A4') {
        parent::__construct($orientation, $unit, $size);
        $this->studentFullName = $studentName;
    }
    function Header() {
        $this->SetFont('Arial', 'B', 16);
        $this->Cell(0, 10, utf8_decode('Confirmation d\'Admission'), 0, 1, 'C');
        $this->SetFont('Arial','I',10);
        $this->Cell(0,7, utf8_decode('Candidat: ') . utf8_decode($this->studentFullName),0,1,'C');
        $this->Ln(10);
    }
    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 10, 'Page ' . $this->PageNo() . '/{nb}', 0, 0, 'C');
        $this->SetX(-70);
        $this->Cell(0,10, utf8_decode('Date de validation: ') . date('d/m/Y'),0,0,'R');
    }
    function InfoRow($label, $value) {
        $this->SetFont('Arial', 'B', 11);
        $this->Cell(60, 8, utf8_decode($label . " :"), 0, 0, 'L');
        $this->SetFont('Arial', '', 11);
        $this->MultiCell(0, 8, utf8_decode(strval($value)), 0, 'L');
        $this->Ln(1);
    }
    function AcceptanceMessage() {
        $this->Ln(10);
        $this->SetFont('Arial', 'B', 12);
        $this->SetTextColor(34, 139, 34);
        $this->Cell(0, 10, utf8_decode('Félicitations ! Votre Inscription a été Acceptée.'), 0, 1, 'C');
        $this->SetTextColor(0, 0, 0);
        $this->Ln(5);
        $this->SetFont('Arial', '', 10);
        $this->MultiCell(0,6, utf8_decode("Nous avons le plaisir de vous informer que votre candidature a été retenue. Vous trouverez ci-dessous un récapitulatif de vos informations d'inscription. D'autres informations concernant les prochaines étapes vous seront communiquées ultérieurement."));
        $this->Ln(10);
    }
}

function send_status_update_email($to_email, $student_name, $student_id, $new_status, $motif = '', $pdf_attachment_path = null, $pdf_attachment_name = null) {
    $mail = new PHPMailer(true);
    try {
        $mail->SMTPDebug = SMTP::DEBUG_OFF;
        $mail->isSMTP();
        $mail->Host       = $_ENV['MAIL_HOST'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $_ENV['MAIL_USERNAME'];
        $mail->Password   = $_ENV['MAIL_PASSWORD'];
        $mail->SMTPSecure = $_ENV['MAIL_SECURE'];
        $mail->Port       = (int) $_ENV['MAIL_PORT'];

        $mail->setFrom($_ENV['MAIL_FROM'], $_ENV['MAIL_FROM_NAME']);
        $mail->addAddress($to_email, $student_name);
        $mail->CharSet = 'UTF-8';
        $mail->isHTML(true);

        if ($new_status === 'valide') {
            $mail->Subject = utf8_decode('Félicitations ! Votre inscription N°' . $student_id . ' a été validée');
            $mail->Body    = "<h1>Chèr(e) " . htmlspecialchars($student_name) . ",</h1>
                              <p>Nous avons le plaisir de vous informer que votre demande d'inscription (Numéro de dossier: <strong>" . htmlspecialchars($student_id) . "</strong>) a été <strong>acceptée</strong> !</p>
                              <p>Vous trouverez ci-joint un document PDF contenant les détails de votre inscription et la confirmation de votre admission.</p>
                              <p>Nous vous contacterons prochainement pour vous informer des prochaines étapes.</p>
                              <p>Cordialement,<br>Le Service des Admissions</p>";
            if ($pdf_attachment_path && $pdf_attachment_name && file_exists($pdf_attachment_path)) {
                $mail->addAttachment($pdf_attachment_path, $pdf_attachment_name);
            } else if ($pdf_attachment_path) {
                 error_log("Fichier PDF non trouvé pour l'attachement (valide): " . $pdf_attachment_path . " pour étudiant ID: " . $student_id);
            }
        } elseif ($new_status === 'rejete') {
            $mail->Subject = utf8_decode('Information concernant votre demande d\'inscription N°' . $student_id);
            $mail->Body    = "<h1>Bonjour " . htmlspecialchars($student_name) . ",</h1>
                              <p>Nous vous contactons concernant votre demande d'inscription (Numéro de dossier: <strong>" . htmlspecialchars($student_id) . "</strong>).</p>
                              <p>Après examen de votre dossier, nous regrettons de vous informer que votre candidature n'a pas pu être retenue pour le moment.</p>";
            if (!empty($motif)) {
                $mail->Body .= "<p><strong>Motif du rejet :</strong><br>" . nl2br(htmlspecialchars($motif)) . "</p>";
            }
            $mail->Body .= "<p>Nous vous remercions de l'intérêt que vous avez porté à notre établissement.</p>
                              <p>Cordialement,<br>Le Service des Admissions</p>";
        } else {
            error_log("Statut d'email non géré: {$new_status} pour étudiant ID: {$student_id}");
            return false;
        }

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Email pour statut {$new_status} n'a pas pu être envoyé à {$to_email}. Erreur PHPMailer: {$mail->ErrorInfo}. Exception: {$e->getMessage()}");
        return false;
    }
}

$student_id = null;
$student = null;
$allowed_statuses = ['en_attente', 'valide', 'rejete'];

if (isset($_GET['id']) && filter_var($_GET['id'], FILTER_VALIDATE_INT) && (int)$_GET['id'] > 0) {
    $student_id = (int)$_GET['id'];
    try {
        $stmt_get_student = $pdo->prepare("SELECT * FROM etudiants WHERE id_etudiant = ?");
        $stmt_get_student->execute([$student_id]);
        $student = $stmt_get_student->fetch(PDO::FETCH_ASSOC);
        if (!$student) {
            $_SESSION['admin_error'] = "Aucun étudiant trouvé avec l'ID: " . $student_id;
            header("Location: dashboard.php");
            exit;
        }
    } catch (PDOException $e) {
        error_log("Erreur récupération étudiant (edit_status ID: {$student_id}): " . $e->getMessage());
        $_SESSION['admin_error'] = "Erreur lors de la récupération des données de l'étudiant.";
        header("Location: dashboard.php");
        exit;
    }
} else {
    $_SESSION['admin_error'] = "ID étudiant non valide ou manquant.";
    header("Location: dashboard.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    if (!isset($_POST['student_id']) || (int)$_POST['student_id'] !== $student_id) {
        $_SESSION['edit_error'] = "Erreur d'identification de l'étudiant (incohérence ID).";
        header("Location: edit_student_status.php?id=" . $student_id);
        exit;
    }

    $new_status = $_POST['statut_inscription'] ?? '';
    $motif = trim($_POST['motif_statut'] ?? '');

    if (!in_array($new_status, $allowed_statuses)) {
        $_SESSION['edit_error'] = "Statut sélectionné non valide.";
        header("Location: edit_student_status.php?id=" . $student_id); exit;
    }
    if ($new_status === 'rejete' && empty($motif)) {
        $_SESSION['edit_error'] = "Le motif est obligatoire si vous rejetez l'inscription.";
        header("Location: edit_student_status.php?id=" . $student_id); exit;
    }

    try {
        $sql_update = "UPDATE etudiants SET statut_inscription = ?, motif_statut = ?, date_mise_a_jour_statut = NOW() WHERE id_etudiant = ?";
        $stmt_update = $pdo->prepare($sql_update);
        $stmt_update->execute([$new_status, ($new_status === 'valide' ? null : $motif) , $student_id]);

        if ($stmt_update->rowCount() > 0) {
            $pdf_file_to_attach = null;
            $pdf_filename_for_email = null;

            if ($new_status === 'valide') {
                $student_full_name_for_pdf = $student['prenom'] . ' ' . $student['nom'];
                $pdf = new PDF_Acceptance_Receipt($student_full_name_for_pdf);
                $pdf->AliasNbPages();
                $pdf->AddPage();
                $pdf->SetMargins(15,15,15);
                $pdf->SetAutoPageBreak(true, 20);
                $pdf->AcceptanceMessage();
                $pdf->SetFont('Arial', 'BU', 13);
                $pdf->Cell(0, 10, utf8_decode('Détails de l\'Inscription'), 0, 1, 'L');
                $pdf->Ln(2);
                $pdf->InfoRow('Numéro de dossier', $student['id_etudiant']);
                $pdf->InfoRow('Nom Complet', $student_full_name_for_pdf);
                $pdf->InfoRow('Email', $student['email']);
                $pdf->InfoRow('CIN', $student['cin']);
                $pdf->InfoRow('Code Massar', $student['code_massar']);
                $pdf->InfoRow('Ville', $student['ville']);
                $pdf->InfoRow('Académie', $student['academie']);
                $pdf->InfoRow('Note Mathématiques', number_format((float)$student['note_math'],2));
                $pdf->InfoRow('Note Physique', number_format((float)$student['note_physique'],2));
                $pdf->InfoRow('Note Français', number_format((float)$student['note_francais'],2));
                $pdf->InfoRow('Moyenne Nationale', number_format((float)$student['moyenne_nationale'],2));
                $pdf->InfoRow('Moyenne Régionale', number_format((float)$student['moyenne_regionale'],2));

                $temp_receipt_dir = dirname(__DIR__) . '/temp_receipts/';
                if (!is_dir($temp_receipt_dir)) {
                    if(!@mkdir($temp_receipt_dir, 0755, true) && !is_dir($temp_receipt_dir)){
                         error_log("Échec de la création du dossier temporaire pour PDF: " . $temp_receipt_dir);
                    }
                }
                if (is_dir($temp_receipt_dir) && is_writable($temp_receipt_dir)) {
                    $pdf_filename_on_server = $temp_receipt_dir . 'Confirmation_Admission_' . preg_replace('/[^A-Za-z0-9]/', '_', $student['cin']) . '_' . $student_id . '.pdf';
                    $pdf->Output('F', $pdf_filename_on_server);

                    if (file_exists($pdf_filename_on_server)) {
                        $pdf_file_to_attach = $pdf_filename_on_server;
                        $pdf_filename_for_email = 'Confirmation_Admission_' . $student['cin'] . '.pdf';
                    } else {
                         error_log("Échec de la sauvegarde du PDF d'acceptation pour l'étudiant ID: " . $student_id . " à " . $pdf_filename_on_server);
                    }
                } else {
                     error_log("Le dossier temporaire pour PDF n'est pas accessible en écriture ou n'existe pas: " . $temp_receipt_dir);
                }
            }

            $email_sent = send_status_update_email(
                $student['email'],
                $student['prenom'] . ' ' . $student['nom'],
                $student_id,
                $new_status,
                ($new_status === 'rejete' ? $motif : ''),
                $pdf_file_to_attach,
                $pdf_filename_for_email
            );

            if ($pdf_file_to_attach && file_exists($pdf_file_to_attach)) {
                @unlink($pdf_file_to_attach);
            }

            $status_message = "Le statut de l'étudiant " . htmlspecialchars($student['prenom'] . ' ' . $student['nom']) . " a été mis à jour.";
            if ($new_status === 'valide' || $new_status === 'rejete') {
                if ($email_sent) {
                    $status_message .= " Un email de notification a été envoyé à l'étudiant.";
                } else {
                    $status_message .= " ATTENTION: L'email de notification n'a pas pu être envoyé (vérifiez la configuration SMTP et l'adresse email de l'étudiant).";
                }
            }
            $_SESSION['admin_message'] = $status_message;

        } else {
            $_SESSION['admin_message'] = "Aucune modification apportée au statut (peut-être déjà le même ou l'ID étudiant est incorrect).";
        }
        header("Location: dashboard.php");
        exit;

    } catch (PDOException $e) {
        error_log("Erreur MàJ statut étudiant ID {$student_id}: " . $e->getMessage());
        $_SESSION['edit_error'] = "Une erreur technique est survenue lors de la mise à jour du statut.";
        header("Location: edit_student_status.php?id=" . $student_id);
        exit;
    } catch (Exception $general_exception) {
        error_log("Erreur générale lors du traitement du statut étudiant ID {$student_id}: " . $general_exception->getMessage());
        $_SESSION['edit_error'] = "Une erreur inattendue est survenue : " . $general_exception->getMessage();
        header("Location: edit_student_status.php?id=" . $student_id);
        exit;
    }
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Modifier Statut - <?php echo $student ? htmlspecialchars($student['prenom'] . ' ' . $student['nom']) : 'Étudiant Inconnu'; ?></title>
    <link rel="stylesheet" href="./edit_student_status.css">
</head>
<body>
    <div class="navbar">
        <div>Modifier Statut - <?php echo isset($_SESSION['admin_nom']) ? htmlspecialchars($_SESSION['admin_nom']) : 'Admin'; ?></div>
        <div>
            <a href="dashboard.php">Tableau de Bord</a>
            <a href="manage_messages.php">Gérer Messages</a>
            <a href="logout.php">Déconnexion</a>
        </div>
    </div>

    <div class="container">
        <h1>Modifier le Statut de l'Inscription</h1>
        <?php if ($student): ?>
            <p>Étudiant: <strong><?php echo htmlspecialchars($student['prenom'] . ' ' . $student['nom']); ?></strong> (<?php echo htmlspecialchars($student['email']); ?>)</p>
            <p class="current-status">Statut actuel: <strong><?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $student['statut_inscription']))); ?></strong></p>

            <?php if ($page_error_message): ?>
                <p class="session-message error-message"><?php echo htmlspecialchars($page_error_message); ?></p>
            <?php endif; ?>
            <?php if ($page_success_message): ?>
                <p class="session-message success-message"><?php echo htmlspecialchars($page_success_message); ?></p>
            <?php endif; ?>

            <form action="edit_student_status.php?id=<?php echo $student_id; ?>" method="POST">
                <input type="hidden" name="student_id" value="<?php echo $student_id; ?>">

                <div class="form-group">
                    <label for="statut_inscription">Nouveau Statut:</label>
                    <select id="statut_inscription" name="statut_inscription" required>
                        <?php foreach ($allowed_statuses as $status_value): ?>
                            <option value="<?php echo $status_value; ?>" <?php echo ($student['statut_inscription'] == $status_value) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $status_value))); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="motif_statut">Motif/Commentaire (obligatoire si 'Rejeté', optionnel si 'Validé'):</label>
                    <textarea id="motif_statut" name="motif_statut" rows="4"><?php echo htmlspecialchars($student['motif_statut'] ?? ''); ?></textarea>
                </div>

                <button type="submit" name="update_status" class="btn btn-primary">Mettre à Jour le Statut</button>
                <a href="view_student.php?id=<?php echo $student_id; ?>" class="btn btn-secondary">Annuler</a>
            </form>
        <?php else: ?>
            <p class="session-message error-message">Impossible de charger les informations de l'étudiant. Veuillez vérifier l'ID et réessayer.</p>
            <a href="dashboard.php" class="btn btn-secondary">Retour au Tableau de Bord</a>
        <?php endif; ?>
    </div>
</body>
</html>