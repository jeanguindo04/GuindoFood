<?php
session_start();
require_once '../config/database.php';

// La vérification d'administrateur a été supprimée pour permettre un accès direct

// Vérifier si l'ID de l'utilisateur est fourni
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error_message'] = "ID d'utilisateur invalide.";
    header('Location: utilisateurs.php');
    exit();
}

$user_id = $_GET['id'];

// Connexion à la base de données
$database = new Database();
$db = $database->getConnection();

// Récupérer les informations de l'utilisateur
$query = "SELECT * FROM utilisateurs WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $user_id);
$stmt->execute();

if ($stmt->rowCount() == 0) {
    $_SESSION['error_message'] = "Utilisateur introuvable.";
    header('Location: utilisateurs.php');
    exit();
}

$utilisateur = $stmt->fetch(PDO::FETCH_ASSOC);

// Récupérer les commandes de l'utilisateur
$query_commandes = "SELECT c.*, 
                   (SELECT COUNT(*) FROM details_commande WHERE commande_id = c.id) as nb_produits
                   FROM commandes c 
                   WHERE c.utilisateur_id = :user_id 
                   ORDER BY c.date_commande DESC";
$stmt_commandes = $db->prepare($query_commandes);
$stmt_commandes->bindParam(':user_id', $user_id);
$stmt_commandes->execute();
$commandes = $stmt_commandes->fetchAll(PDO::FETCH_ASSOC);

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
    <title>Détails de l'utilisateur - GuindoFood Admin</title>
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
        .avatar-large {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background-color: #6c757d;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 2rem;
            margin: 0 auto 20px;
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
                        <i class="fas fa-shopping-cart me-2"></i> Commandes
                    </a>
                    <a href="plats.php">
                        <i class="fas fa-utensils me-2"></i> Plats
                    </a>
                    <a href="categories.php">
                        <i class="fas fa-list me-2"></i> Catégories
                    </a>
                    <a href="utilisateurs.php" class="active">
                        <i class="fas fa-users me-2"></i> Utilisateurs
                    </a>
                    <a href="logout.php" class="mt-auto">
                        <i class="fas fa-sign-out-alt me-2"></i> Déconnexion
                    </a>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-10 content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Détails de l'utilisateur</h2>
                    <a href="utilisateurs.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i> Retour à la liste
                    </a>
                </div>
                
                <div class="row">
                    <!-- Informations de l'utilisateur -->
                    <div class="col-md-4 mb-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Informations personnelles</h5>
                            </div>
                            <div class="card-body text-center">
                                <div class="avatar-large" style="background-color: <?php echo sprintf('#%06X', crc32($utilisateur['email']) & 0xFFFFFF); ?>">
                                    <?php echo strtoupper(substr($utilisateur['prenom'], 0, 1) . substr($utilisateur['nom'], 0, 1)); ?>
                                </div>
                                
                                <h4><?php echo htmlspecialchars($utilisateur['prenom'] . ' ' . $utilisateur['nom']); ?></h4>
                                
                                <p class="mb-2">
                                    <?php if ($utilisateur['role'] == 'admin'): ?>
                                        <span class="badge bg-danger">Administrateur</span>
                                    <?php else: ?>
                                        <span class="badge bg-primary">Client</span>
                                    <?php endif; ?>
                                </p>
                                
                                <hr>
                                
                                <div class="text-start">
                                    <p><strong><i class="fas fa-envelope me-2"></i> Email:</strong> <?php echo htmlspecialchars($utilisateur['email']); ?></p>
                                    <p><strong><i class="fas fa-phone me-2"></i> Téléphone:</strong> <?php echo htmlspecialchars($utilisateur['telephone'] ?: 'Non renseigné'); ?></p>
                                    <p><strong><i class="fas fa-map-marker-alt me-2"></i> Adresse:</strong> <?php echo htmlspecialchars($utilisateur['adresse'] ?: 'Non renseignée'); ?></p>
                                    <p><strong><i class="fas fa-calendar-alt me-2"></i> Inscrit le:</strong> <?php echo date('d/m/Y', strtotime($utilisateur['created_at'])); ?></p>
                                    <p><strong><i class="fas fa-clock me-2"></i> Dernière mise à jour:</strong> <?php echo date('d/m/Y', strtotime($utilisateur['updated_at'])); ?></p>
                                </div>
                            </div>
                            <div class="card-footer">
                                <?php if ($utilisateur['id'] != 1): ?>
                                <button type="button" class="btn btn-primary w-100" data-bs-toggle="modal" data-bs-target="#roleModal">
                                    <i class="fas fa-user-cog me-2"></i> Modifier le rôle
                                </button>
                                <?php else: ?>
                                <button type="button" class="btn btn-primary w-100" disabled>
                                    <i class="fas fa-user-shield me-2"></i> Administrateur principal
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Historique des commandes -->
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Historique des commandes</h5>
                            </div>
                            <div class="card-body">
                                <?php if (count($commandes) > 0): ?>
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Date</th>
                                                <th>Montant</th>
                                                <th>Produits</th>
                                                <th>Statut</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($commandes as $commande): ?>
                                            <tr>
                                                <td>#<?php echo $commande['id']; ?></td>
                                                <td><?php echo date('d/m/Y H:i', strtotime($commande['date_commande'])); ?></td>
                                                <td><?php echo number_format($commande['montant_total'], 0, ',', ' '); ?> FCFA</td>
                                                <td><span class="badge bg-secondary"><?php echo $commande['nb_produits']; ?> article(s)</span></td>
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
                                <?php else: ?>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i> Cet utilisateur n'a pas encore passé de commande.
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal pour changer le rôle -->
    <div class="modal fade" id="roleModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Modifier le rôle de <?php echo htmlspecialchars($utilisateur['prenom'] . ' ' . $utilisateur['nom']); ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="post" action="utilisateurs.php">
                    <div class="modal-body">
                        <input type="hidden" name="user_id" value="<?php echo $utilisateur['id']; ?>">
                        <div class="mb-3">
                            <label for="nouveau_role" class="form-label">Nouveau rôle</label>
                            <select name="nouveau_role" id="nouveau_role" class="form-select">
                                <option value="client" <?php echo $utilisateur['role'] == 'client' ? 'selected' : ''; ?>>Client</option>
                                <option value="admin" <?php echo $utilisateur['role'] == 'admin' ? 'selected' : ''; ?>>Administrateur</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" name="update_role" class="btn btn-primary">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
