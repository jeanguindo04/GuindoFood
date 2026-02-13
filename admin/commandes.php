<?php
session_start();
require_once '../config/database.php';
require_once 'config/admin_auth.php';

// Vérifier si l'utilisateur est connecté en tant qu'administrateur
require_admin_auth();

// Connexion à la base de données
$database = new Database();
$db = $database->getConnection();

// Récupérer toutes les commandes avec les informations du client
$query = "SELECT c.*, u.nom as nom_utilisateur, u.prenom as prenom_utilisateur 
          FROM commandes c 
          LEFT JOIN utilisateurs u ON c.utilisateur_id = u.id 
          ORDER BY c.date_commande DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$commandes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Mettre à jour le statut d'une commande si demandé
if (isset($_POST['update_status'])) {
        $commande_id = $_POST['commande_id'];
        $nouveau_statut = $_POST['nouveau_statut'];
        
            $update_query = "UPDATE commandes SET statut = :statut WHERE id = :id";
            $update_stmt = $db->prepare($update_query);
            $update_stmt->bindParam(':statut', $nouveau_statut);
            $update_stmt->bindParam(':id', $commande_id);
            
            if ($update_stmt->execute()) {
        $_SESSION['success_message'] = "Statut de la commande mis à jour avec succès.";
    } else {
        $_SESSION['error_message'] = "Erreur lors de la mise à jour du statut.";
    }
    
    // Rediriger pour éviter la resoumission du formulaire
    header('Location: commandes.php');
    exit();
}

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
    <title>Gestion des Commandes - GuindoFood</title>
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
                    <a href="index.php">
                        <i class="fas fa-tachometer-alt me-2"></i> Tableau de bord
                    </a>
                    <a href="commandes.php" class="active">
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
                <h2 class="mb-4">Gestion des Commandes</h2>
                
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
                
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Liste des commandes</h5>
                        <div>
                            <select id="filter-status" class="form-select form-select-sm">
                                <option value="">Tous les statuts</option>
                                <option value="en_attente">En attente</option>
                                <option value="confirmee">Confirmée</option>
                                <option value="en_preparation">En préparation</option>
                                <option value="en_livraison">En livraison</option>
                                <option value="livree">Livrée</option>
                                <option value="annulee">Annulée</option>
                            </select>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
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
                                    <?php foreach ($commandes as $commande): ?>
                                    <tr class="commande-row" data-status="<?php echo $commande['statut']; ?>">
                                        <td>#<?php echo $commande['id']; ?></td>
                                        <td>
                                            <?php 
                                            if (!empty($commande['nom_utilisateur'])) {
                                                echo htmlspecialchars($commande['prenom_utilisateur'] . ' ' . $commande['nom_utilisateur']);
                                            } else {
                                                echo htmlspecialchars($commande['nom_client']);
                                            }
                                            ?>
                                        </td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($commande['date_commande'])); ?></td>
                                        <td><?php echo number_format($commande['montant_total'], 0, ',', ' '); ?> FCFA</td>
                                        <td>
                                            <span class="status-badge <?php echo getStatusClass($commande['statut']); ?>">
                                                <?php echo getStatusLabel($commande['statut']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group">
                                                <a href="details_commande.php?id=<?php echo $commande['id']; ?>" class="btn btn-sm btn-info">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <button type="button" class="btn btn-sm btn-primary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <ul class="dropdown-menu">
                                                    <li><h6 class="dropdown-header">Changer le statut</h6></li>
                                                    <li>
                                                        <form action="commandes.php" method="post">
                                                            <input type="hidden" name="commande_id" value="<?php echo $commande['id']; ?>">
                                                            <input type="hidden" name="nouveau_statut" value="en_attente">
                                                            <button type="submit" name="update_status" class="dropdown-item">En attente</button>
                                                        </form>
                                                    </li>
                                                    <li>
                                                        <form action="commandes.php" method="post">
                                                            <input type="hidden" name="commande_id" value="<?php echo $commande['id']; ?>">
                                                            <input type="hidden" name="nouveau_statut" value="confirmee">
                                                            <button type="submit" name="update_status" class="dropdown-item">Confirmée</button>
                                                        </form>
                                                    </li>
                                                    <li>
                                                        <form action="commandes.php" method="post">
                                                            <input type="hidden" name="commande_id" value="<?php echo $commande['id']; ?>">
                                                            <input type="hidden" name="nouveau_statut" value="en_preparation">
                                                            <button type="submit" name="update_status" class="dropdown-item">En préparation</button>
                                                        </form>
                                                    </li>
                                                    <li>
                                                        <form action="commandes.php" method="post">
                                                            <input type="hidden" name="commande_id" value="<?php echo $commande['id']; ?>">
                                                            <input type="hidden" name="nouveau_statut" value="en_livraison">
                                                            <button type="submit" name="update_status" class="dropdown-item">En livraison</button>
                                                        </form>
                                                    </li>
                                                    <li>
                                                        <form action="commandes.php" method="post">
                                                            <input type="hidden" name="commande_id" value="<?php echo $commande['id']; ?>">
                                                            <input type="hidden" name="nouveau_statut" value="livree">
                                                            <button type="submit" name="update_status" class="dropdown-item">Livrée</button>
                                                        </form>
                                                    </li>
                                                    <li>
                                                        <form action="commandes.php" method="post">
                                                            <input type="hidden" name="commande_id" value="<?php echo $commande['id']; ?>">
                                                            <input type="hidden" name="nouveau_statut" value="annulee">
                                                            <button type="submit" name="update_status" class="dropdown-item">Annulée</button>
                                                        </form>
                                                    </li>
                                                </ul>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    
                                    <?php if (empty($commandes)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center">Aucune commande trouvée</td>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Filtrer les commandes par statut
        document.addEventListener('DOMContentLoaded', function() {
            const filterStatus = document.getElementById('filter-status');
            const rows = document.querySelectorAll('.commande-row');
            
            filterStatus.addEventListener('change', function() {
                const status = this.value;
                
                rows.forEach(row => {
                    if (!status || row.dataset.status === status) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            });
        });
    </script>
</body>
</html>
