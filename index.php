<?php
session_start();
require_once 'includes/db.php';

$messages_accueil = [];
try { 
    $stmt_msg = $pdo->query("SELECT titre, contenu FROM messages_accueil WHERE est_actif = TRUE ORDER BY date_publication DESC");
    $messages_accueil = $stmt_msg->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Erreur récupération messages accueil: " . $e->getMessage()); 

}

$form_data = $_SESSION['form_data'] ?? [];
$form_errors = $_SESSION['form_errors'] ?? [];
unset($_SESSION['form_data'], $_SESSION['form_errors']);

if (!function_exists('display_error')) {
    function display_error($field_name, $errors_array) {
        if (isset($errors_array[$field_name])) {
            echo '<span class="field-error-message">' . htmlspecialchars($errors_array[$field_name]) . '</span>';
        }
    }
}

$villes_maroc_universitaires = [
    "Agadir", "Beni Mellal", "Casablanca", "El Jadida", "Errachidia", "Fès", "Kénitra", "Khouribga",
    "Marrakech", "Meknès", "Mohammédia", "Nador", "Oujda", "Rabat", "Safi", "Salé", "Settat",
    "Tanger", "Taza", "Tétouan", "Laâyoune", "Dakhla"
];
sort($villes_maroc_universitaires); 

$academies_maroc = [
    "Béni Mellal-Khénifra",
    "Casablanca-Settat",
    "Dakhla-Oued Ed Dahab",
    "Drâa-Tafilalet",
    "Fès-Meknès",
    "Guelmim-Oued Noun",
    "Laâyoune-Sakia El Hamra",
    "Marrakech-Safi",
    "L'Oriental",
    "Rabat-Salé-Kénitra",
    "Souss-Massa",
    "Tanger-Tétouan-Al Hoceïma"
];
sort($academies_maroc); 

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription Post-Baccalauréat - Maroc</title>
    <link rel="stylesheet" href="./index.css">
</head>
<body>
    <div class="container">
        <h1>Inscription des Nouveaux Bacheliers au Maroc</h1>

        <a href="verifier_statut.php" class="btn-verifier-statut">Vérifier le Statut de Mon Inscription</a>

        <?php if (!empty($messages_accueil)): ?>
            <div class="messages-accueil">
                <h2>Informations Importantes</h2>
                <?php foreach ($messages_accueil as $message): ?>
                    <div>
                        <h3><?php echo htmlspecialchars($message['titre']); ?></h3>
                        <p><?php echo nl2br(htmlspecialchars($message['contenu'])); ?></p>
                    </div>
                    <?php if (next($messages_accueil)): ?><hr><?php endif; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_message'])): ?>
            <p class="session-message error-message"><?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?></p>
        <?php endif; ?>
        <?php if (isset($_SESSION['success_message'])): ?>
            <p class="session-message success-message"><?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?></p>
        <?php endif; ?>

        <form action="process_inscription.php" method="POST" enctype="multipart/form-data" id="inscriptionForm" novalidate>
            <h2>Informations Personnelles</h2>
            <label for="nom">Nom:</label>
            <input type="text" id="nom" name="nom" value="<?php echo htmlspecialchars($form_data['nom'] ?? ''); ?>" required>
            <?php display_error('nom', $form_errors); ?>

            <label for="prenom">Prénom:</label>
            <input type="text" id="prenom" name="prenom" value="<?php echo htmlspecialchars($form_data['prenom'] ?? ''); ?>" required>
            <?php display_error('prenom', $form_errors); ?>

            <label for="email">Email:</label>
            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($form_data['email'] ?? ''); ?>" required>
            <?php display_error('email', $form_errors); ?>

            <label for="telephone">Téléphone (Optionnel):</label>
            <input type="tel" id="telephone" name="telephone" value="<?php echo htmlspecialchars($form_data['telephone'] ?? ''); ?>">
            <?php display_error('telephone', $form_errors); ?>

            <label for="cin">CIN (Code Identification Nationale):</label>
            <input type="text" id="cin" name="cin" value="<?php echo htmlspecialchars($form_data['cin'] ?? ''); ?>" required pattern="^(?=.*[A-Za-z])(?=.*\d)[A-Za-z\d]{6,}$" title="Au moins 6 caractères, avec lettres et chiffres. Ex: A123456">
            <?php display_error('cin', $form_errors); ?>

            <label for="code_massar">Code Massar:</label>
            <input type="text" id="code_massar" name="code_massar" value="<?php echo htmlspecialchars($form_data['code_massar'] ?? ''); ?>" required pattern="^[A-Z]\d{9}$" title="Format: une lettre majuscule suivie de 9 chiffres. Ex: E123456789">
            <?php display_error('code_massar', $form_errors); ?>

            <label for="ville">Ville de résidence / d'étude:</label>
            <select id="ville" name="ville" required>
                <option value="">-- Choisir une ville --</option>
                <?php foreach ($villes_maroc_universitaires as $ville_option): ?>
                    <option value="<?php echo htmlspecialchars($ville_option); ?>" <?php echo (($form_data['ville'] ?? '') === $ville_option) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($ville_option); ?>
                    </option>
                <?php endforeach; ?>
                <option value="Autre">Autre (préciser si nécessaire)</option> 
            </select>
            <?php display_error('ville', $form_errors); ?>

            <label for="academie">Académie Régionale de l'Éducation et de la Formation:</label>
            <select id="academie" name="academie" required>
                <option value="">-- Choisir une académie --</option>
                <?php foreach ($academies_maroc as $academie_option): ?>
                    <option value="<?php echo htmlspecialchars($academie_option); ?>" <?php echo (($form_data['academie'] ?? '') === $academie_option) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($academie_option); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php display_error('academie', $form_errors); ?>

            <h2>Notes du Baccalauréat</h2>
            <small>Utilisez un point (.) pour les décimales, ex: 14.5</small><br>
            <label for="note_math">Mathématiques (0-20):</label>
            <input type="text" id="note_math" name="note_math" value="<?php echo htmlspecialchars($form_data['note_math'] ?? ''); ?>" required pattern="^(20(\.0{1,2})?|[0-1]?[0-9](\.\d{1,2})?)$" title="Note entre 0 et 20. Ex: 14.5 ou 14.50">
            <?php display_error('note_math', $form_errors); ?>

            <label for="note_physique">Physique (0-20):</label>
            <input type="text" id="note_physique" name="note_physique" value="<?php echo htmlspecialchars($form_data['note_physique'] ?? ''); ?>" required pattern="^(20(\.0{1,2})?|[0-1]?[0-9](\.\d{1,2})?)$" title="Note entre 0 et 20.">
            <?php display_error('note_physique', $form_errors); ?>

            <label for="note_francais">Français (0-20):</label>
            <input type="text" id="note_francais" name="note_francais" value="<?php echo htmlspecialchars($form_data['note_francais'] ?? ''); ?>" required pattern="^(20(\.0{1,2})?|[0-1]?[0-9](\.\d{1,2})?)$" title="Note entre 0 et 20.">
            <?php display_error('note_francais', $form_errors); ?>

            <h2>Moyennes (Calculées automatiquement après soumission)</h2>
            <label for="moyenne_nationale">Moyenne Nationale:</label>
            <input type="text" id="moyenne_nationale" name="moyenne_nationale" readonly class="readonly" placeholder="Calculée côté serveur">

            <label for="moyenne_regionale">Moyenne Régionale:</label>
            <input type="text" id="moyenne_regionale" name="moyenne_regionale" readonly class="readonly" placeholder="Calculée côté serveur">
            <small>Note: Les moyennes sont calculées indicativement. La formule exacte sera appliquée côté serveur.</small>

            <h2>Téléversement de Documents</h2>
            <label for="copie_bac">Copie du BAC (PDF, JPG, PNG - Max 2Mo):</label>
            <input type="file" id="copie_bac" name="copie_bac" accept=".pdf,.jpg,.jpeg,.png" required>
            <?php display_error('copie_bac', $form_errors); ?>

            <label for="releves_notes">Relevés de notes (PDF, JPG, PNG - Max 2Mo):</label>
            <input type="file" id="releves_notes" name="releves_notes" accept=".pdf,.jpg,.jpeg,.png" required>
            <?php display_error('releves_notes', $form_errors); ?>

            <label for="copie_cin">Copie CIN (PDF, JPG, PNG - Max 2Mo):</label>
            <input type="file" id="copie_cin" name="copie_cin" accept=".pdf,.jpg,.jpeg,.png" required>
            <?php display_error('copie_cin', $form_errors); ?>

            <br><br>
            <button type="submit">Soumettre l'Inscription</button>
        </form>
    </div>

    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('inscriptionForm');
            const noteMathInput = document.getElementById('note_math');
            const notePhysiqueInput = document.getElementById('note_physique');
            const noteFrancaisInput = document.getElementById('note_francais');
            const moyenneNationaleOutput = document.getElementById('moyenne_nationale');
            const moyenneRegionaleOutput = document.getElementById('moyenne_regionale');

            function formatNoteInput(event) {
                let value = event.target.value;
                value = value.replace(/[^0-9.,]/g, ''); 
                value = value.replace(/,/g, '.'); 
                const parts = value.split('.');
                if (parts.length > 2) {
                    value = parts[0] + '.' + parts.slice(1).join('');
                }
                event.target.value = value;
            }

             function validateAndCalculateAverages() {
                let mathValid = false, physiqueValid = false, francaisValid = false;
                let math = NaN, physique = NaN, francais = NaN;

                const processNote = (inputElement) => {
                    let valStr = inputElement.value.replace(',', '.').trim();
                    let valNum = parseFloat(valStr);
                    if (valStr !== '' && !isNaN(valNum) && valNum >= 0 && valNum <= 20) {

                        const decimalPart = valStr.split('.')[1];
                        if (!decimalPart || decimalPart.length <= 2) {
                           return valNum;
                        }
                    }
                    return NaN; 
                };

                math = processNote(noteMathInput);
                physique = processNote(notePhysiqueInput);
                francais = processNote(noteFrancaisInput);

                mathValid = !isNaN(math);
                physiqueValid = !isNaN(physique);
                francaisValid = !isNaN(francais);


                if (mathValid && physiqueValid) {
                    const nat = (math + physique) / 2;
                    moyenneNationaleOutput.value = nat.toFixed(2);

                    if (francaisValid) {
                        const reg = (math + physique + francais) / 3; 
                        moyenneRegionaleOutput.value = reg.toFixed(2);
                    } else {
                        moyenneRegionaleOutput.value = '';
                    }
                } else {
                    moyenneNationaleOutput.value = '';
                    moyenneRegionaleOutput.value = '';
                }
            }


            [noteMathInput, notePhysiqueInput, noteFrancaisInput].forEach(input => {
                input.addEventListener('input', formatNoteInput); 
                input.addEventListener('input', validateAndCalculateAverages); 
            });

            validateAndCalculateAverages(); 

            form.addEventListener('submit', function(event) {
                let isValidOverall = true;
                validateAndCalculateAverages();

                form.querySelectorAll('input[required], select[required]').forEach(function(input) {
                    if (!input.value.trim() && input.type !== 'file') {
                        isValidOverall = false;
                        let errorSpan = input.nextElementSibling;
                        if (!errorSpan || !errorSpan.classList.contains('field-error-message')) {
                            errorSpan = document.createElement('span');
                            errorSpan.className = 'field-error-message';
                            input.parentNode.insertBefore(errorSpan, input.nextSibling);
                        }
                        if (!errorSpan.textContent) errorSpan.textContent = 'Ce champ est requis.';
                         input.style.borderColor = 'red';
                    } else if (input.type !== 'file' && input.style.borderColor === 'red'){
                         input.style.borderColor = '#ccc'; 
                         let errorSpan = input.nextElementSibling;
                         if (errorSpan && errorSpan.classList.contains('field-error-message')) {
                            if (errorSpan.textContent === 'Ce champ est requis.') errorSpan.textContent = '';
                         }
                    }
                });

                form.querySelectorAll('input[type="file"][required]').forEach(function(fileInput) {
                    let errorSpan = fileInput.nextElementSibling;
                    if (!errorSpan || !errorSpan.classList.contains('field-error-message')) {
                        errorSpan = document.createElement('span');
                        errorSpan.className = 'field-error-message';
                        fileInput.parentNode.insertBefore(errorSpan, fileInput.nextSibling);
                    }

                    if (fileInput.files.length === 0) {
                        isValidOverall = false;
                        errorSpan.textContent = 'Ce fichier est requis.';
                        fileInput.style.borderColor = 'red';
                    } else {
                         if (fileInput.style.borderColor === 'red') fileInput.style.borderColor = '#ccc';
                         if (errorSpan.textContent === 'Ce fichier est requis.') errorSpan.textContent = '';
                    }
                });

                [noteMathInput, notePhysiqueInput, noteFrancaisInput].forEach(function(noteInput){
                    if(noteInput.value.trim() !== ''){ 
                        const pattern = new RegExp(noteInput.pattern);
                        if(!pattern.test(noteInput.value.replace(',', '.'))){
                            isValidOverall = false;
                            let errorSpan = noteInput.nextElementSibling;
                            if (!errorSpan || !errorSpan.classList.contains('field-error-message')) {
                                errorSpan = document.createElement('span');
                                errorSpan.className = 'field-error-message';
                                noteInput.parentNode.insertBefore(errorSpan, noteInput.nextSibling);
                            }
                            errorSpan.textContent = noteInput.title || 'Format de note invalide (0-20).';
                            noteInput.style.borderColor = 'red';
                        } else if (noteInput.style.borderColor === 'red'){
                             noteInput.style.borderColor = '#ccc';
                        }
                    }
                });


                if (!isValidOverall) {
                    event.preventDefault();
                    alert("Veuillez corriger les erreurs dans le formulaire.");
                }
            });
        });
    </script>
</body>
</html>