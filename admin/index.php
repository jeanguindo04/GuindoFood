<?php
session_start();
require_once '../config/database.php';
require_once 'config/admin_auth.php';

// Vérifier si l'utilisateur est connecté en tant qu'administrateur
require_admin_auth();

// Connexion à la base de données
$database = new Database();
$db = $database->getConnection();

// Récupérer les statistiques
// 1. Nombre total de commandes
$query = "SELECT COUNT(*) as total FROM commandes";
$stmt = $db->prepare($query);
$stmt->execute();
$total_commandes = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// 2. Nombre de commandes par statut
$query = "SELECT statut, COUNT(*) as nombre FROM commandes GROUP BY statut";
$stmt = $db->prepare($query);
$stmt->execute();
$commandes_par_statut = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 3. Nombre total d'utilisateurs
$query = "SELECT COUNT(*) as total FROM utilisateurs";
$stmt = $db->prepare($query);
$stmt->execute();
$total_utilisateurs = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// 4. Nombre d'utilisateurs par rôle
$query = "SELECT role, COUNT(*) as nombre FROM utilisateurs GROUP BY role";
$stmt = $db->prepare($query);
$stmt->execute();
$utilisateurs_par_role = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 5. Nombre total de plats
$query = "SELECT COUNT(*) as total FROM plats";
$stmt = $db->prepare($query);
$stmt->execute();
$total_plats = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// 6. Plats les plus commandés
$query = "SELECT p.id, p.nom, p.prix, COUNT(dc.plat_id) as nombre_commandes 
          FROM plats p 
          JOIN details_commande dc ON p.id = dc.plat_id 
          GROUP BY p.id 
          ORDER BY nombre_commandes DESC 
          LIMIT 5";
$stmt = $db->prepare($query);
$stmt->execute();
$plats_populaires = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 7. Chiffre d'affaires total
$query = "SELECT SUM(montant_total) as total FROM commandes WHERE statut != 'annulee'";
$stmt = $db->prepare($query);
$stmt->execute();
$chiffre_affaires = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// 8. Commandes récentes
$query = "SELECT c.id, c.date_commande, c.montant_total, c.statut, 
          COALESCE(CONCAT(u.prenom, ' ', u.nom), c.nom_client) as nom_client 
          FROM commandes c 
          LEFT JOIN utilisateurs u ON c.utilisateur_id = u.id 
          ORDER BY c.date_commande DESC 
          LIMIT 5";
$stmt = $db->prepare($query);
$stmt->execute();
$commandes_recentes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 9. Réservations récentes
$query = "SELECT r.id, r.nom, r.date_reservation, r.heure_reservation, r.nombre_personnes, r.statut 
          FROM reservations r 
          ORDER BY r.date_reservation DESC, r.heure_reservation DESC 
          LIMIT 3";
$stmt = $db->prepare($query);
$stmt->execute();
$reservations_recentes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$query = "SELECT COUNT(*) as total FROM reservations";
$stmt = $db->prepare($query);
$stmt->execute();   
$total_reservations = $stmt->fetch(PDO::FETCH_ASSOC)['total'];



// Fonction pour obtenir le nom de la classe CSS en fonction du statut
function getStatusClass($statut) {
    switch ($statut) {
        case 'en_attente':
            return 'bg-warning';
        case 'confirmee':
            return 'bg-info';
        case 'en_preparation':
            return 'bg-primary';
        case 'en_livraison':
            return 'bg-secondary';
        case 'livree':
            return 'bg-success';
        case 'annulee':
            return 'bg-danger';
        default:
            return 'bg-light';
    }
}

// Fonction pour obtenir la classe CSS pour les statuts de réservation
function getReservationStatusClass($statut) {
    switch ($statut) {
        case 'confirmee':
            return 'bg-success';
        case 'en_attente':
            return 'bg-warning';
        case 'annulee':
            return 'bg-danger';
        default:
            return 'bg-light';
    }
}

// Fonction pour traduire le statut en français
function getStatusLabel($statut) {
    switch ($statut) {
        case 'en_attente':
            return 'En attente';
        case 'confirmee':
            return 'Confirmée';
        case 'en_preparation':
            return 'En préparation';
        case 'en_livraison':
            return 'En livraison';
        case 'livree':
            return 'Livrée';
        case 'annulee':
            return 'Annulée';
        default:
            return $statut;
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord - GuindoFood Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .sidebar {
            min-height: 100vh;
            background-color: #343a40;
            color: white;
        }
        .sidebar a {
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            padding: 10px 15px;
            display: block;
        }
        .sidebar a:hover {
            color: white;
            background-color: rgba(255, 255, 255, 0.1);
        }
        .sidebar a.active {
            background-color: #007bff;
            color: white;
        }
        .content {
            padding: 20px;
        }
        .dashboard-card {
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
            height: 100%;
        }
        .dashboard-card:hover {
            transform: translateY(-5px);
        }
        .dashboard-card .card-header {
            border-radius: 10px 10px 0 0;
            font-weight: 600;
        }
        .dashboard-card .card-body {
            padding: 1.5rem;
        }
        .stat-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }
        .stat-value {
            font-size: 2rem;
            font-weight: 700;
        }
        .stat-label {
            font-size: 1rem;
            color:rgb(254, 255, 255);
        }
        .chart-container {
            height: 250px;
        }
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            color: white;
            font-size: 0.8rem;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 sidebar p-0">
                <div class="d-flex flex-column">
                    <div class="p-3 text-center">
                        <h4>GuindoFood Admin</h4>
                    </div>
                    <a href="index.php" class="active">
                        <i class="fas fa-tachometer-alt me-2"></i> Tableau de bord
                    </a>
                    <a href="commandes.php">
                        <i class="fas fa-shopping-cart me-2"></i> Commandes
                    </a>    
                    <a href="reservations.php">
                        <i class="fas fa-calendar-alt me-2"></i> Réservations
                    </a>    
                    <a href="plats.php">
                        <i class="fas fa-utensils me-2"></i> Plats
                    </a>
                    <a href="categories.php">
                        <i class="fas fa-list me-2"></i> Catégories
                    </a>
                    <a href="utilisateurs.php">
                        <i class="fas fa-users me-2"></i> Utilisateurs
                    </a>
                    <a href="logout.php" class="mt-auto">
                        <i class="fas fa-sign-out-alt me-2"></i> Déconnexion
                    </a>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-10 content">
                <h2 class="mb-4">Tableau de bord</h2>
                
                <?php if (isset($_SESSION['success_message'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['error_message'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                
                <!-- Statistiques générales -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card dashboard-card bg-primary text-white">
                            <div class="card-body text-center">
                                <div class="stat-icon">
                                    <i class="fas fa-shopping-cart"></i>
                                </div>
                                <div class="stat-value"><?php echo $total_commandes; ?></div>
                                <div class="stat-label">Commandes totales</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card dashboard-card bg-primary text-white">
                            <div class="card-body text-center">
                                <div class="stat-icon">
                                    <i class="fas fa-calendar-alt"></i>
                                </div>
                                <div class="stat-value"><?php echo $total_reservations; ?></div>
                                <div class="stat-label">Reservations</div>
                            </div>
                        </div>
                    </div>  
                    <div class="col-md-3">
                        <div class="card dashboard-card bg-success text-white">
                            <div class="card-body text-center">
                                <div class="stat-icon">
                                    <i class="fas fa-money-bill-wave"></i>
                                </div>
                                <div class="stat-value"><?php echo number_format($chiffre_affaires, 0, ',', ' '); ?> FCFA</div>
                                <div class="stat-label">Chiffre d'affaires</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card dashboard-card bg-info text-white">
                            <div class="card-body text-center">
                                <div class="stat-icon">
                                    <i class="fas fa-users"></i>
                                </div>
                                <div class="stat-value"><?php echo $total_utilisateurs; ?></div>
                                <div class="stat-label">Utilisateurs inscrits</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card dashboard-card bg-warning text-white">
                            <div class="card-body text-center">
                                <div class="stat-icon">
                                    <i class="fas fa-utensils"></i>
                                </div>
                                <div class="stat-value"><?php echo $total_plats; ?></div>
                                <div class="stat-label">Plats au menu</div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Graphiques et statistiques détaillées -->
                <div class="row mb-4">
                    <!-- Commandes par statut -->
                    <div class="col-md-6">
                        <div class="card dashboard-card">
                            <div class="card-header">
                                <i class="fas fa-chart-pie me-2"></i> Commandes par statut
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="commandesChart"></canvas>
                                </div>
                                <div class="mt-3">
                                    <div class="row">
                                        <?php foreach ($commandes_par_statut as $statut): ?>
                                        <div class="col-md-6 mb-2">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <span>
                                                    <span class="status-badge <?php echo getStatusClass($statut['statut']); ?>">
                                                        <?php echo getStatusLabel($statut['statut']); ?>
                                                    </span>
                                                </span>
                                                <span class="fw-bold"><?php echo $statut['nombre']; ?></span>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Plats les plus populaires -->
                    <div class="col-md-6">
                        <div class="card dashboard-card">
                            <div class="card-header">
                                <i class="fas fa-star me-2"></i> Plats les plus populaires
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="platsChart"></canvas>
                                </div>
                                <div class="mt-3">
                                    <div class="table-responsive">
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Plat</th>
                                                    <th>Prix</th>
                                                    <th>Commandes</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($plats_populaires as $plat): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($plat['nom']); ?></td>
                                                    <td><?php echo number_format($plat['prix'], 0, ',', ' '); ?> FCFA</td>
                                                    <td><span class="badge bg-primary"><?php echo $plat['nombre_commandes']; ?></span></td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Commandes récentes -->
                <div class="row mb-4">
                    <div class="col-md-12">
                        <div class="card dashboard-card">
                            <div class="card-header">
                                <i class="fas fa-clock me-2"></i> Commandes récentes
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Client</th>
                                                <th>Date</th>
                                                <th>Montant</th>
                                                <th>Statut</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($commandes_recentes as $commande): ?>
                                            <tr>
                                                <td>#<?php echo $commande['id']; ?></td>
                                                <td><?php echo htmlspecialchars($commande['nom_client']); ?></td>
                                                <td><?php echo date('d/m/Y H:i', strtotime($commande['date_commande'])); ?></td>
                                                <td><?php echo number_format($commande['montant_total'], 0, ',', ' '); ?> FCFA</td>
                                                <td>
                                                    <span class="status-badge <?php echo getStatusClass($commande['statut']); ?>">
                                                        <?php echo getStatusLabel($commande['statut']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <a href="details_commande.php?id=<?php echo $commande['id']; ?>" class="btn btn-sm btn-info">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Réservations récentes -->
                <div class="row">
                    <div class="col-md-12">
                        <div class="card dashboard-card">
                            <div class="card-header">
                                <i class="fas fa-calendar-alt me-2"></i> Réservations récentes
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Client</th>
                                                <th>Date</th>
                                                <th>Heure</th>
                                                <th>Personnes</th>
                                                <th>Statut</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($reservations_recentes as $reservation): ?>
                                            <tr>
                                                <td>#<?php echo $reservation['id']; ?></td>
                                                <td><?php echo htmlspecialchars($reservation['nom']); ?></td>
                                                <td><?php echo date('d/m/Y', strtotime($reservation['date_reservation'])); ?></td>
                                                <td><?php echo $reservation['heure_reservation']; ?></td>
                                                <td><?php echo $reservation['nombre_personnes']; ?></td>
                                                <td>
                                                    <span class="status-badge <?php echo getReservationStatusClass($reservation['statut']); ?>">
                                                        <?php echo getStatusLabel($reservation['statut']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <a href="details_reservation.php?id=<?php echo $reservation['id']; ?>" class="btn btn-sm btn-info">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                            
                                            <?php if (empty($reservations_recentes)): ?>
                                            <tr>
                                                <td colspan="7" class="text-center py-3">Aucune réservation récente</td>
                                            </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Données pour le graphique des commandes par statut
            const commandesData = {
                labels: [
                    <?php foreach ($commandes_par_statut as $statut): ?>
                    '<?php echo getStatusLabel($statut['statut']); ?>',
                    <?php endforeach; ?>
                ],
                datasets: [{
                    data: [
                        <?php foreach ($commandes_par_statut as $statut): ?>
                        <?php echo $statut['nombre']; ?>,
                        <?php endforeach; ?>
                    ],
                    backgroundColor: [
                        <?php foreach ($commandes_par_statut as $statut): ?>
                        '<?php 
                            switch ($statut['statut']) {
                                case 'en_attente': echo 'rgba(255, 193, 7, 0.8)'; break;
                                case 'confirmee': echo 'rgba(23, 162, 184, 0.8)'; break;
                                case 'en_preparation': echo 'rgba(0, 123, 255, 0.8)'; break;
                                case 'en_livraison': echo 'rgba(108, 117, 125, 0.8)'; break;
                                case 'livree': echo 'rgba(40, 167, 69, 0.8)'; break;
                                case 'annulee': echo 'rgba(220, 53, 69, 0.8)'; break;
                                default: echo 'rgba(173, 181, 189, 0.8)';
                            }
                        ?>',
                        <?php endforeach; ?>
                    ],
                    borderWidth: 1
                }]
            };

            // Données pour le graphique des plats les plus populaires
            const platsData = {
                labels: [
                    <?php foreach ($plats_populaires as $plat): ?>
                    '<?php echo htmlspecialchars($plat['nom']); ?>',
                    <?php endforeach; ?>
                ],
                datasets: [{
                    label: 'Nombre de commandes',
                    data: [
                        <?php foreach ($plats_populaires as $plat): ?>
                        <?php echo $plat['nombre_commandes']; ?>,
                        <?php endforeach; ?>
                    ],
                    backgroundColor: 'rgba(0, 123, 255, 0.8)',
                    borderColor: 'rgba(0, 123, 255, 1)',
                    borderWidth: 1
                }]
            };

            // Configuration du graphique des commandes
            const commandesChart = new Chart(
                document.getElementById('commandesChart'),
                {
                    type: 'doughnut',
                    data: commandesData,
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom'
                            }
                        }
                    }
                }
            );

            // Configuration du graphique des plats
            const platsChart = new Chart(
                document.getElementById('platsChart'),
                {
                    type: 'bar',
                    data: platsData,
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    precision: 0
                                }
                            }
                        },
                        plugins: {
                            legend: {
                                display: false
                            }
                        }
                    }
                }
            );
        });
    </script>
</body>
</html>
