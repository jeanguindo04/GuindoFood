<?php
session_start();
require_once '../config/database.php';

// La vérification d'administrateur a été supprimée pour permettre un accès direct

// Vérifier si l'ID de la commande est fourni
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: index.php');
    exit();
}

$commande_id = $_GET['id'];

// Connexion à la base de données
$database = new Database();
$db = $database->getConnection();

// Récupérer les informations de la commande
$query = "SELECT c.*, u.nom as nom_utilisateur, u.prenom as prenom_utilisateur, u.email as email_utilisateur, u.telephone as telephone_utilisateur
          FROM commandes c 
          LEFT JOIN utilisateurs u ON c.utilisateur_id = u.id 
          WHERE c.id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $commande_id);
$stmt->execute();

if ($stmt->rowCount() == 0) {
    $_SESSION['error_message'] = "Commande introuvable.";
    header('Location: index.php');
    exit();
}

$commande = $stmt->fetch(PDO::FETCH_ASSOC);

// Récupérer les détails de la commande (produits)
$query_details = "SELECT d.*, p.nom as nom_plat, p.image_url 
                 FROM details_commande d 
                 LEFT JOIN plats p ON d.plat_id = p.id 
                 WHERE d.commande_id = :commande_id";
$stmt_details = $db->prepare($query_details);
$stmt_details->bindParam(':commande_id', $commande_id);
$stmt_details->execute();
$details = $stmt_details->fetchAll(PDO::FETCH_ASSOC);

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

// Fonction pour traduire le mode de paiement en français
function getPaymentMethodLabel($mode) {
    switch ($mode) {
        case 'carte':
            return 'Carte bancaire';
        case 'livraison':
            return 'Paiement à la livraison';
        default:
            return $mode;
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détails de la commande - Administration</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/receipt.css">
    <style>
        .sidebar {
            background-color: #343a40;
            min-height: 100vh;
        }
        
        .sidebar a {
            color: rgba(255, 255, 255, 0.8);
            padding: 10px 15px;
            text-decoration: none;
            display: block;
            transition: all 0.3s;
        }
        
        .sidebar a:hover, .sidebar a.active {
            color: #fff;
            background-color: rgba(255, 255, 255, 0.1);
        }
        
        .content {
            padding: 20px;
        }
        
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            color: white;
            font-size: 0.85rem;
            display: inline-block;
        }
        
        .product-img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 5px;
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
                    <a href="reservations.php">
                        <i class="fas fa-calendar me-2"></i> Réservations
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
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Détails de la commande <span class="order-id">#<?php echo $commande_id; ?></span></h2>
                    <a href="index.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i> Retour aux commandes
                    </a>
                </div>
                
                <div class="row">
                    <!-- Informations de la commande -->
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Informations de la commande</h5>
                            </div>
                            <div class="card-body">
                                <div class="row mb-2">
                                    <div class="col-md-4 fw-bold">Statut:</div>
                                    <div class="col-md-8">
                                        <span class="status-badge order-status <?php echo getStatusClass($commande['statut']); ?>">
                                            <?php echo getStatusLabel($commande['statut']); ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="row mb-2">
                                    <div class="col-md-4 fw-bold">Date de commande:</div>
                                    <div class="col-md-8 order-date"><?php echo date('d/m/Y H:i', strtotime($commande['date_commande'])); ?></div>
                                </div>
                                <div class="row mb-2">
                                    <div class="col-md-4 fw-bold">Montant total:</div>
                                    <div class="col-md-8 total-amount"><?php echo number_format($commande['montant_total'], 0, ',', ' '); ?> FCFA</div>
                                </div>
                                <div class="row mb-2">
                                    <div class="col-md-4 fw-bold">Mode de paiement:</div>
                                    <div class="col-md-8 payment-method"><?php echo getPaymentMethodLabel($commande['mode_paiement']); ?></div>
                                </div>
                                <?php if (!empty($commande['instructions_speciales'])): ?>
                                <div class="row mb-2">
                                    <div class="col-md-4 fw-bold">Instructions:</div>
                                    <div class="col-md-8"><?php echo htmlspecialchars($commande['instructions_speciales']); ?></div>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Informations du client -->
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Informations du client</h5>
                            </div>
                            <div class="card-body">
                                <div class="row mb-2">
                                    <div class="col-md-4 fw-bold">Nom:</div>
                                    <div class="col-md-8 customer-name">
                                        <?php 
                                        if (!empty($commande['nom_utilisateur'])) {
                                            echo htmlspecialchars($commande['prenom_utilisateur'] . ' ' . $commande['nom_utilisateur']);
                                        } else {
                                            echo htmlspecialchars($commande['nom_client']);
                                        }
                                        ?>
                                    </div>
                                </div>
                                <div class="row mb-2">
                                    <div class="col-md-4 fw-bold">Email:</div>
                                    <div class="col-md-8 customer-email">
                                        <?php 
                                        if (!empty($commande['email_utilisateur'])) {
                                            echo htmlspecialchars($commande['email_utilisateur']);
                                        } else {
                                            echo htmlspecialchars($commande['email_client']);
                                        }
                                        ?>
                                    </div>
                                </div>
                                <div class="row mb-2">
                                    <div class="col-md-4 fw-bold">Téléphone:</div>
                                    <div class="col-md-8 customer-phone">
                                        <?php 
                                        if (!empty($commande['telephone_utilisateur'])) {
                                            echo htmlspecialchars($commande['telephone_utilisateur']);
                                        } else {
                                            echo htmlspecialchars($commande['telephone_client']);
                                        }
                                        ?>
                                    </div>
                                </div>
                                <div class="row mb-2">
                                    <div class="col-md-4 fw-bold">Adresse:</div>
                                    <div class="col-md-8 customer-address"><?php echo htmlspecialchars($commande['adresse_livraison']); ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Détails des produits commandés -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Produits commandés</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Image</th>
                                        <th>Produit</th>
                                        <th>Prix unitaire</th>
                                        <th>Quantité</th>
                                        <th>Sous-total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($details as $detail): ?>
                                    <tr class="order-item">
                                        <td>
                                            <?php if (!empty($detail['image_url'])): ?>
                                                <img src="../<?php echo $detail['image_url']; ?>" alt="<?php echo htmlspecialchars($detail['nom_plat']); ?>" class="product-img">
                                            <?php else: ?>
                                                <div class="bg-secondary product-img d-flex align-items-center justify-content-center text-white">
                                                    <i class="fas fa-image"></i>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="item-name"><?php echo htmlspecialchars($detail['nom_plat']); ?></td>
                                        <td class="item-price"><?php echo number_format($detail['prix_unitaire'], 0, ',', ' '); ?> FCFA</td>
                                        <td class="item-quantity"><?php echo $detail['quantite']; ?></td>
                                        <td class="item-subtotal"><?php echo number_format($detail['sous_total'], 0, ',', ' '); ?> FCFA</td>
                                    </tr>
                                    <?php endforeach; ?>
                                    
                                    <?php if (empty($details)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center">Aucun produit trouvé pour cette commande</td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="4" class="text-end fw-bold">Total:</td>
                                        <td class="fw-bold"><?php echo number_format($commande['montant_total'], 0, ',', ' '); ?> FCFA</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Actions -->
                <div class="mt-4">
                    <div class="d-flex justify-content-between">
                        <a href="index.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-2"></i> Retour aux commandes
                        </a>
                        <div>
                            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#statusModal">
                                <i class="fas fa-edit me-2"></i> Modifier le statut
                            </button>
                            <a href="#" class="btn btn-success ms-2" onclick="printReceipt(); return false;">
                                <i class="fas fa-print me-2"></i> Imprimer
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Modal pour changer le statut -->
                <div class="modal fade" id="statusModal" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Modifier le statut de la commande #<?php echo $commande_id; ?></h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <form method="post" action="index.php">
                                <div class="modal-body">
                                    <input type="hidden" name="commande_id" value="<?php echo $commande_id; ?>">
                                    <div class="mb-3">
                                        <label for="nouveau_statut" class="form-label">Nouveau statut</label>
                                        <select name="nouveau_statut" id="nouveau_statut" class="form-select">
                                            <option value="en_attente" <?php echo $commande['statut'] == 'en_attente' ? 'selected' : ''; ?>>En attente</option>
                                            <option value="confirmee" <?php echo $commande['statut'] == 'confirmee' ? 'selected' : ''; ?>>Confirmée</option>
                                            <option value="en_preparation" <?php echo $commande['statut'] == 'en_preparation' ? 'selected' : ''; ?>>En préparation</option>
                                            <option value="en_livraison" <?php echo $commande['statut'] == 'en_livraison' ? 'selected' : ''; ?>>En livraison</option>
                                            <option value="livree" <?php echo $commande['statut'] == 'livree' ? 'selected' : ''; ?>>Livrée</option>
                                            <option value="annulee" <?php echo $commande['statut'] == 'annulee' ? 'selected' : ''; ?>>Annulée</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                                    <button type="submit" name="update_status" class="btn btn-primary">Enregistrer</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/receipt.js"></script>
</body>
</html>
