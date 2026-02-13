<?php
session_start();
require_once '../config/database.php';
require_once 'config/admin_auth.php';

// Vérifier si l'utilisateur est connecté en tant qu'administrateur
require_admin_auth();

// Connexion à la base de données
$database = new Database();
$db = $database->getConnection();

// Initialisation des messages
$success_message = '';
$error_message = '';

// Traitement des actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = filter_input(INPUT_GET, 'id', FILTER_SANITIZE_NUMBER_INT);
    $action = $_GET['action'];
    
    if ($action === 'confirmer') {
        try {
            $stmt = $db->prepare("UPDATE reservations SET statut = 'confirmee' WHERE id = :id");
            $stmt->bindParam(':id', $id);
            if ($stmt->execute()) {
                $_SESSION['success_message'] = "La réservation a été confirmée avec succès.";
                header("Location: reservations.php");
                exit;
            }
        } catch (PDOException $e) {
            $error_message = "Erreur lors de la confirmation: " . $e->getMessage();
        }
    } elseif ($action === 'annuler') {
        try {
            $stmt = $db->prepare("UPDATE reservations SET statut = 'annulee' WHERE id = :id");
            $stmt->bindParam(':id', $id);
            if ($stmt->execute()) {
                $_SESSION['success_message'] = "La réservation a été annulée avec succès.";
                header("Location: reservations.php");
                exit;
            }
        } catch (PDOException $e) {
            $error_message = "Erreur lors de l'annulation: " . $e->getMessage();
        }
    } elseif ($action === 'supprimer') {
        try {
            $stmt = $db->prepare("DELETE FROM reservations WHERE id = :id");
            $stmt->bindParam(':id', $id);
            if ($stmt->execute()) {
                $_SESSION['success_message'] = "La réservation a été supprimée avec succès.";
                header("Location: reservations.php");
                exit;
            }
        } catch (PDOException $e) {
            $error_message = "Erreur lors de la suppression: " . $e->getMessage();
        }
    }
}

// Récupération des réservations
$statut_filter = isset($_GET['statut']) ? $_GET['statut'] : '';
$date_filter = isset($_GET['date']) ? $_GET['date'] : '';

$query = "SELECT * FROM reservations WHERE 1=1";
$params = [];

if (!empty($statut_filter)) {
    $query .= " AND statut = :statut";
    $params[':statut'] = $statut_filter;
}

if (!empty($date_filter)) {
    $query .= " AND date_reservation = :date";
    $params[':date'] = $date_filter;
}

$query .= " ORDER BY date_reservation ASC, heure_reservation ASC";

try {
    $stmt = $db->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error_message = "Erreur lors de la récupération des réservations: " . $e->getMessage();
    $reservations = [];
}

// Récupération des dates distinctes pour le filtre
try {
    $stmt = $db->query("SELECT DISTINCT date_reservation FROM reservations ORDER BY date_reservation ASC");
    $dates = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $dates = [];
}

// Fonction pour obtenir la classe CSS en fonction du statut
function getStatusClass($statut) {
    switch ($statut) {
        case 'confirmee':
            return 'success';
        case 'en_attente':
            return 'warning';
        case 'annulee':
            return 'danger';
        default:
            return 'secondary';
    }
}

// Fonction pour traduire le statut en français
function getStatusLabel($statut) {
    switch ($statut) {
        case 'confirmee':
            return 'Confirmée';
        case 'en_attente':
            return 'En attente';
        case 'annulee':
            return 'Annulée';
        default:
            return 'Inconnu';
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des réservations - GuindoFood Admin</title>
    <link rel="stylesheet" href="/fin/assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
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
                    <a href="commandes.php">
                        <i class="fas fa-shopping-cart me-2"></i> Commandes
                    </a>
                    <a href="reservations.php" class="active">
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
                <h2 class="mb-4">Gestion des Réservations</h2>
                
                <?php if (isset($_SESSION['success_message'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo $_SESSION['success_message']; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php unset($_SESSION['success_message']); ?>
                <?php endif; ?>
                
                <?php if (!empty($error_message)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo $error_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Liste des réservations</h5>
                        <div>
                            <form action="" method="GET" class="d-flex gap-2">
                                <select name="statut" id="filter-status" class="form-select form-select-sm">
                                    <option value="">Tous les statuts</option>
                                    <option value="en_attente" <?php echo $statut_filter === 'en_attente' ? 'selected' : ''; ?>>En attente</option>
                                    <option value="confirmee" <?php echo $statut_filter === 'confirmee' ? 'selected' : ''; ?>>Confirmée</option>
                                    <option value="annulee" <?php echo $statut_filter === 'annulee' ? 'selected' : ''; ?>>Annulée</option>
                                </select>
                                
                                <select name="date" id="filter-date" class="form-select form-select-sm">
                                    <option value="">Toutes les dates</option>
                                    <?php foreach ($dates as $date): ?>
                                        <option value="<?php echo $date; ?>" <?php echo $date_filter === $date ? 'selected' : ''; ?>>
                                            <?php echo date('d/m/Y', strtotime($date)); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                
                                <button type="submit" class="btn btn-sm btn-primary">Filtrer</button>
                                
                                <?php if (!empty($statut_filter) || !empty($date_filter)): ?>
                                    <a href="reservations.php" class="btn btn-sm btn-outline-secondary">Réinitialiser</a>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>
                    
                    <div class="card-body">
                        <?php if (empty($reservations)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-calendar-times fa-4x mb-3 text-muted"></i>
                                <p class="text-muted">Aucune réservation trouvée</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Nom</th>
                                            <th>Contact</th>
                                            <th>Date</th>
                                            <th>Heure</th>
                                            <th>Personnes</th>
                                            <th>Statut</th>
                                            <th>Message</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($reservations as $reservation): ?>
                                            <tr>
                                                <td>#<?php echo $reservation['id']; ?></td>
                                                <td><?php echo htmlspecialchars($reservation['nom']); ?></td>
                                                <td>
                                                    <div><i class="fas fa-envelope me-1"></i> <?php echo htmlspecialchars($reservation['email']); ?></div>
                                                    <div><i class="fas fa-phone me-1"></i> <?php echo htmlspecialchars($reservation['telephone']); ?></div>
                                                </td>
                                                <td><?php echo date('d/m/Y', strtotime($reservation['date_reservation'])); ?></td>
                                                <td><?php echo $reservation['heure_reservation']; ?></td>
                                                <td><?php echo $reservation['nombre_personnes']; ?> <?php echo $reservation['nombre_personnes'] > 1 ? 'personnes' : 'personne'; ?></td>
                                                <td>
                                                    <span class="badge bg-<?php echo getStatusClass($reservation['statut']); ?>">
                                                        <?php echo getStatusLabel($reservation['statut']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if (!empty($reservation['message'])): ?>
                                                        <button type="button" class="btn btn-sm btn-outline-info" 
                                                                data-bs-toggle="modal" data-bs-target="#messageModal"
                                                                onclick="showMessage('<?php echo htmlspecialchars(addslashes($reservation['message'])); ?>')">
                                                            <i class="fas fa-eye"></i> Voir
                                                        </button>
                                                    <?php else: ?>
                                                        <span class="text-muted">Aucun</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="btn-group">
                                                        <a href="details_reservation.php?id=<?php echo $reservation['id']; ?>" 
                                                           class="btn btn-sm btn-info">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                        
                                                        <?php if ($reservation['statut'] === 'en_attente'): ?>
                                                            <a href="?action=confirmer&id=<?php echo $reservation['id']; ?>" 
                                                               class="btn btn-sm btn-success" >
                                                                <i class="fas fa-check"></i>
                                                            </a>
                                                        <?php endif; ?>
                                                        
                                                        <?php if ($reservation['statut'] !== 'annulee'): ?>
                                                            <a href="?action=annuler&id=<?php echo $reservation['id']; ?>" 
                                                               class="btn btn-sm btn-warning">
                                                                <i class="fas fa-times"></i>
                                                            </a>
                                                        <?php endif; ?>
                                                        
                                                        <a href="?action=supprimer&id=<?php echo $reservation['id']; ?>" 
                                                           class="btn btn-sm btn-danger">
                                                            <i class="fas fa-trash"></i>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal pour afficher les messages -->
    <div class="modal fade" id="messageModal" tabindex="-1" aria-labelledby="messageModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="messageModalLabel">Message du client</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p id="messageContent"></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Fonction pour afficher le message dans le modal
        function showMessage(message) {
            document.getElementById('messageContent').textContent = message;
        }
        
        // Filtrer les réservations par statut
        document.getElementById('filter-status').addEventListener('change', function() {
            this.form.submit();
        });
        
        // Filtrer les réservations par date
        document.getElementById('filter-date').addEventListener('change', function() {
            this.form.submit();
        });
    </script>
</body>
</html>
