<?php
session_start();
require_once '../config/database.php';

// La vérification d'administrateur a été supprimée pour permettre un accès direct

// Vérifier si l'ID de la commande est fourni
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error_message'] = "ID de commande invalide.";
    header('Location: index.php');
    exit();
}

$commande_id = $_GET['id'];

// Connexion à la base de données
$database = new Database();
$db = $database->getConnection();

// Récupérer les informations de la commande
$query = "SELECT * FROM commandes WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $commande_id);
$stmt->execute();

if ($stmt->rowCount() == 0) {
    $_SESSION['error_message'] = "Commande introuvable.";
    header('Location: index.php');
    exit();
}

$commande = $stmt->fetch(PDO::FETCH_ASSOC);

// Traitement du formulaire de mise à jour
if (isset($_POST['update_status'])) {
    $nouveau_statut = $_POST['nouveau_statut'];
    
    $update_query = "UPDATE commandes SET statut = :statut WHERE id = :id";
    $update_stmt = $db->prepare($update_query);
    $update_stmt->bindParam(':statut', $nouveau_statut);
    $update_stmt->bindParam(':id', $commande_id);
    
    if ($update_stmt->execute()) {
        $_SESSION['success_message'] = "Statut de la commande #$commande_id mis à jour avec succès.";
    } else {
        $_SESSION['error_message'] = "Erreur lors de la mise à jour du statut.";
    }
    
    header('Location: index.php');
    exit();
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
    <title>Modifier le statut - GuindoFood Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body {
            background-color: #f8f9fa;
            padding: 20px;
        }
        .card {
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            border: none;
        }
        .btn-back {
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <a href="index.php" class="btn btn-secondary btn-back">
                    <i class="fas fa-arrow-left me-2"></i> Retour à la liste des commandes
                </a>
                
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">Modifier le statut de la commande #<?php echo $commande_id; ?></h4>
                    </div>
                    <div class="card-body">
                        <form method="post" action="">
                            <div class="mb-3">
                                <label for="statut_actuel" class="form-label">Statut actuel</label>
                                <input type="text" class="form-control" id="statut_actuel" value="<?php echo getStatusLabel($commande['statut']); ?>" disabled>
                            </div>
                            
                            <div class="mb-4">
                                <label for="nouveau_statut" class="form-label">Nouveau statut</label>
                                <select name="nouveau_statut" id="nouveau_statut" class="form-select form-select-lg">
                                    <option value="en_attente" <?php echo $commande['statut'] == 'en_attente' ? 'selected' : ''; ?>>En attente</option>
                                    <option value="confirmee" <?php echo $commande['statut'] == 'confirmee' ? 'selected' : ''; ?>>Confirmée</option>
                                    <option value="en_preparation" <?php echo $commande['statut'] == 'en_preparation' ? 'selected' : ''; ?>>En préparation</option>
                                    <option value="en_livraison" <?php echo $commande['statut'] == 'en_livraison' ? 'selected' : ''; ?>>En livraison</option>
                                    <option value="livree" <?php echo $commande['statut'] == 'livree' ? 'selected' : ''; ?>>Livrée</option>
                                    <option value="annulee" <?php echo $commande['statut'] == 'annulee' ? 'selected' : ''; ?>>Annulée</option>
                                </select>
                            </div>
                            
                            <div class="d-grid">
                                <button type="submit" name="update_status" class="btn btn-primary btn-lg">
                                    <i class="fas fa-save me-2"></i> Enregistrer les modifications
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
