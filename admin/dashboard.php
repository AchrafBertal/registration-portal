<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}
require_once '../includes/db.php';


$search_term = trim($_GET['search'] ?? '');
$filter_academie = $_GET['filter_academie'] ?? '';
$filter_moy_nat_min_str = $_GET['moy_nat_min'] ?? '';
$filter_moy_nat_min = ($filter_moy_nat_min_str !== '') ? filter_var($filter_moy_nat_min_str, FILTER_VALIDATE_FLOAT) : null;
if ($filter_moy_nat_min === false || ($filter_moy_nat_min !== null && ($filter_moy_nat_min < 0 || $filter_moy_nat_min > 20))) {
    $filter_moy_nat_min = null; 
}



$allowed_sort_columns = [
    'id_etudiant' => 'ID', 'nom' => 'Nom', 'prenom' => 'Prénom', 'email' => 'Email',
    'cin' => 'CIN', 'ville' => 'Ville', 'academie' => 'Académie',
    'moyenne_nationale' => 'Moy. Nat.', 'moyenne_regionale' => 'Moy. Rég.',
    'date_inscription' => 'Date Insc.', 'statut_inscription' => 'Statut'
];
$allowed_sort_orders = ['ASC', 'DESC'];

$sort_by_key = $_GET['sort'] ?? 'date_inscription'; 
$sort_order_input = strtoupper($_GET['order'] ?? 'DESC'); 


$sort_by = array_key_exists($sort_by_key, $allowed_sort_columns) ? $sort_by_key : 'date_inscription';
$sort_order = in_array($sort_order_input, $allowed_sort_orders) ? $sort_order_input : 'DESC';


$sql = "SELECT id_etudiant, nom, prenom, email, cin, ville, academie, moyenne_nationale, moyenne_regionale, statut_inscription, date_inscription 
        FROM etudiants";
$params = [];
$conditions = [];

if (!empty($search_term)) {
    $conditions[] = "(nom LIKE :search_term OR prenom LIKE :search_term OR email LIKE :search_term OR cin LIKE :search_term OR ville LIKE :search_term OR academie LIKE :search_term)";
    $params[':search_term'] = "%" . $search_term . "%";
}

if (!empty($filter_academie)) {
    $conditions[] = "academie = :filter_academie";
    $params[':filter_academie'] = $filter_academie;
}

if ($filter_moy_nat_min !== null) {
    $conditions[] = "moyenne_nationale >= :moy_nat_min";
    $params[':moy_nat_min'] = $filter_moy_nat_min;
}

if (!empty($conditions)) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}
$sql .= " ORDER BY `$sort_by` $sort_order"; 

try {
    $stmt_etudiants = $pdo->prepare($sql);
    $stmt_etudiants->execute($params);
    $etudiants = $stmt_etudiants->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Erreur récupération étudiants dashboard: " . $e->getMessage());
    $etudiants = []; 
    $_SESSION['admin_error'] = "Erreur lors du chargement des données des étudiants.";
}



$academies_list = []; 
try {
    $acad_stmt = $pdo->query("SELECT DISTINCT academie FROM etudiants WHERE academie IS NOT NULL AND academie != '' ORDER BY academie ASC");
    $academies_list = $acad_stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) { error_log("Erreur récupération académies: " . $e->getMessage()); }


$status_labels_js = [];
$status_values_js = [];
try {
    $status_query = "SELECT statut_inscription, COUNT(id_etudiant) as count_status FROM etudiants";
    if(!empty($conditions)) { 
    }
    $status_query .= " GROUP BY statut_inscription";

    $status_stmt_chart = $pdo->prepare($status_query);
    $status_stmt_chart->execute(); 
    $status_results = $status_stmt_chart->fetchAll(PDO::FETCH_ASSOC);

    foreach ($status_results as $row) {
        $status_labels_js[] = !empty($row['statut_inscription']) ? ucfirst(str_replace('_', ' ', $row['statut_inscription'])) : 'Non défini';
        $status_values_js[] = (int)$row['count_status'];
    }
} catch (PDOException $e) { error_log("Erreur récupération distribution statuts: " . $e->getMessage()); }

$avg_nat_per_academie_labels_js = [];
$avg_nat_per_academie_values_js = [];
try {

    $avg_stmt = $pdo->query("SELECT academie, AVG(moyenne_nationale) as avg_moy, COUNT(id_etudiant) as student_count 
                             FROM etudiants 
                             WHERE statut_inscription = 'valide' AND academie IS NOT NULL AND academie != ''
                             GROUP BY academie 
                             ORDER BY avg_moy DESC");
    $avg_results = $avg_stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($avg_results as $row) {
        $avg_nat_per_academie_labels_js[] = $row['academie'] . ' (' . $row['student_count'] . ' validés)';
        $avg_nat_per_academie_values_js[] = round((float)$row['avg_moy'], 2);
    }
} catch (PDOException $e) { error_log("Erreur récupération moyennes par académie: " . $e->getMessage()); }

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de Bord Administrateur</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script> <!-- Librairie Chart.js -->
    <link rel="stylesheet" href="./dashboard.css">
    <script>
        function confirmDelete(etudiantId) {
            if (confirm("Êtes-vous sûr de vouloir supprimer cette inscription (ID: " + etudiantId + ") ? Cette action est irréversible.")) {
                const currentParams = new URLSearchParams(window.location.search);
                window.location.href = 'delete_student.php?id=' + etudiantId + '&' + currentParams.toString();
            }
        }
    </script>
</head>
<body>
    <div class="navbar">
        <div class="logo-area">
            <div>Tableau de Bord Admin</div>
        </div>
        <div>
            <span style="margin-right:20px; color: #cbd5e0;">Bienvenue, <?php echo htmlspecialchars($_SESSION['admin_nom'] ?? 'Admin'); ?>!</span>
            <a href="manage_messages.php">Gérer Messages Accueil</a>
            <a href="logout.php">Déconnexion</a>
        </div>
    </div>

    <div class="container">
        <h1>Liste des Inscriptions</h1>

        <?php if (isset($_SESSION['admin_message'])): ?>
            <p class="session-message admin-message"><?php echo htmlspecialchars($_SESSION['admin_message']); unset($_SESSION['admin_message']); ?></p>
        <?php endif; ?>
        <?php if (isset($_SESSION['admin_error'])): ?>
            <p class="session-message admin-error"><?php echo htmlspecialchars($_SESSION['admin_error']); unset($_SESSION['admin_error']); ?></p>
        <?php endif; ?>

        <div class="controls">
            <form method="GET" action="dashboard.php">
                <input type="search" name="search" placeholder="Recherche (Nom, CIN, Email, Ville, Académie)" value="<?php echo htmlspecialchars($search_term); ?>" title="Recherche générale sur plusieurs champs">
                <select name="filter_academie" title="Filtrer par académie">
                    <option value="">Toutes les académies</option>
                    <?php foreach ($academies_list as $acad): ?>
                    <option value="<?php echo htmlspecialchars($acad); ?>" <?php echo ($filter_academie == $acad) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($acad); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <input type="number" name="moy_nat_min" step="0.01" min="0" max="20" placeholder="Moy. Nat. Min" value="<?php echo htmlspecialchars($filter_moy_nat_min_str); ?>" title="Filtrer par Moyenne Nationale Minimale">
                <button type="submit" class="btn btn-primary">Filtrer</button>
                <a href="dashboard.php" class="btn btn-secondary">Réinitialiser</a>
                <a href="export_csv.php?<?php echo http_build_query(array_filter(['search' => $search_term, 'filter_academie' => $filter_academie, 'moy_nat_min' => $filter_moy_nat_min_str])); ?>" class="btn btn-success" style="margin-left: auto;">Exporter en CSV</a>
            </form>
        </div>

        <div class="charts-container">
            <div class="chart-card">
                <h2>Distribution des Statuts</h2>
                <canvas id="statusDistributionChart"></canvas>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <?php
                    
                    function sort_link_with_filters_dashboard($column_key, $column_display, $current_sort_by, $current_sort_order) {
                        $order = ($current_sort_by == $column_key && $current_sort_order == 'ASC') ? 'DESC' : 'ASC';
                        $arrow = ($current_sort_by == $column_key ? ($current_sort_order == 'ASC' ? ' ▲' : ' ▼') : '');
                        
                        
                        $params = $_GET;
                        $params['sort'] = $column_key;
                        $params['order'] = $order;
                        return '<a href="?' . http_build_query($params) . '">' . htmlspecialchars($column_display) . $arrow . '</a>';
                    }

                    foreach ($allowed_sort_columns as $col_key => $col_display): ?>
                        <th><?php echo sort_link_with_filters_dashboard($col_key, $col_display, $sort_by, $sort_order); ?></th>
                    <?php endforeach; ?>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($etudiants)): ?>
                    <tr>
                        <td colspan="<?php echo count($allowed_sort_columns) + 1; ?>" style="text-align:center; padding: 20px; color: #718096; font-style:italic;">Aucune inscription trouvée pour les critères actuels.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($etudiants as $etudiant): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($etudiant['id_etudiant']); ?></td>
                        <td><?php echo htmlspecialchars($etudiant['nom']); ?></td>
                        <td><?php echo htmlspecialchars($etudiant['prenom']); ?></td>
                        <td><?php echo htmlspecialchars($etudiant['email']); ?></td>
                        <td><?php echo htmlspecialchars($etudiant['cin']); ?></td>
                        <td><?php echo htmlspecialchars($etudiant['ville'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($etudiant['academie'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars(number_format((float)($etudiant['moyenne_nationale'] ?? 0), 2, '.', '')); ?></td>
                        <td><?php echo htmlspecialchars(number_format((float)($etudiant['moyenne_regionale'] ?? 0), 2, '.', '')); ?></td>
                        <td><?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($etudiant['date_inscription']))); ?></td>
                        <td><?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $etudiant['statut_inscription'] ?? 'N/A'))); ?></td>
                        <td class="action-links">
                            <a href="view_student.php?id=<?php echo $etudiant['id_etudiant']; ?>" title="Voir les détails de l'étudiant">Voir</a>
                            <a href="edit_student_status.php?id=<?php echo $etudiant['id_etudiant']; ?>" class="status-action" title="Modifier le statut de l'inscription">Statut</a>
                            <a href="javascript:void(0);" onclick="confirmDelete(<?php echo $etudiant['id_etudiant']; ?>)" class="delete" title="Supprimer cette inscription">Suppr.</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const statusData = <?php echo json_encode($status_values_js); ?>;
    const statusLabels = <?php echo json_encode($status_labels_js); ?>;
    const statusChartCanvas = document.getElementById('statusDistributionChart');

    if (statusChartCanvas && statusLabels.length > 0 && statusData.length > 0 && statusLabels.length === statusData.length) {
        new Chart(statusChartCanvas.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: statusLabels,
                datasets: [{
                    label: 'Inscriptions par Statut',
                    data: statusData,
                    backgroundColor: [
                        'rgba(255, 159, 64, 0.75)', 
                        'rgba(75, 192, 192, 0.75)', 
                        'rgba(255, 99, 132, 0.75)',  
                    ],
                    borderColor: '#fff',
                    borderWidth: 2,
                    hoverOffset: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { padding: 15, boxWidth: 12, font: { size: 11 } } },
                    tooltip: { boxPadding: 3, titleFont: {size: 13}, bodyFont: {size: 12} }
                }
            }
        });
    } else if (statusChartCanvas) {
        statusChartCanvas.parentElement.innerHTML = "<p style='text-align:center; color:#718096; padding: 30px 10px; font-style:italic;'>Aucune donnée disponible pour la distribution des statuts.</p>";
    }

   
});
</script>
</body>
</html>