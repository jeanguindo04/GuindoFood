<?php
session_start();
require_once '../config/database.php';

// La vérification d'administrateur a été supprimée pour permettre un accès direct

// Vérifier si l'ID du plat est fourni
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error_message'] = "ID de plat invalide.";
    header('Location: plats.php');
    exit();
}

$plat_id = $_GET['id'];

// Connexion à la base de données
$database = new Database();
$db = $database->getConnection();

// Récupérer les informations du plat
$query = "SELECT p.*, c.nom as categorie_nom 
          FROM plats p 
          LEFT JOIN categories c ON p.categorie_id = c.id 
          WHERE p.id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $plat_id);
$stmt->execute();

if ($stmt->rowCount() == 0) {
    $_SESSION['error_message'] = "Plat introuvable.";
    header('Location: plats.php');
    exit();
}

$plat = $stmt->fetch(PDO::FETCH_ASSOC);

// Traitement de la suppression
if (isset($_POST['confirm_delete'])) {
    // Récupérer l'image actuelle
    $query_image = "SELECT image_url FROM plats WHERE id = :id";
    $stmt_image = $db->prepare($query_image);
    $stmt_image->bindParam(':id', $plat_id);
    $stmt_image->execute();
    $current_image = $stmt_image->fetch(PDO::FETCH_ASSOC)['image_url'];
    
    // Suppression dans la base de données
    $query = "DELETE FROM plats WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $plat_id);
    
    if ($stmt->execute()) {
        // Supprimer l'image si elle existe
        if (!empty($current_image) && file_exists("../" . $current_image)) {
            unlink("../" . $current_image);
        }
        
        $_SESSION['success_message'] = "Le plat \"" . htmlspecialchars($plat['nom']) . "\" a été supprimé avec succès.";
    } else {
        $_SESSION['error_message'] = "Erreur lors de la suppression du plat.";
    }
    
    header('Location: plats.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Supprimer un plat - GuindoFood Admin</title>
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
        .product-img {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 5px;
            margin-bottom: 15px;
        }
        .warning-text {
            color: #dc3545;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <a href="plats.php" class="btn btn-secondary btn-back">
                    <i class="fas fa-arrow-left me-2"></i> Retour à la liste des plats
                </a>
                
                <div class="card">
                    <div class="card-header bg-danger text-white">
                        <h4 class="mb-0">Confirmer la suppression</h4>
                    </div>
                    <div class="card-body text-center">
                        <?php if (!empty($plat['image_url'])): ?>
                            <img src="../<?php echo $plat['image_url']; ?>" alt="<?php echo htmlspecialchars($plat['nom']); ?>" class="product-img">
                        <?php else: ?>
                            <div class="bg-secondary product-img d-flex align-items-center justify-content-center text-white mx-auto">
                                <i class="fas fa-image fa-2x"></i>
                            </div>
                        <?php endif; ?>
                        
                        <h5 class="mb-3"><?php echo htmlspecialchars($plat['nom']); ?></h5>
                        
                        <div class="mb-3">
                            <p><strong>Catégorie:</strong> <?php echo htmlspecialchars($plat['categorie_nom']); ?></p>
                            <p><strong>Prix:</strong> <?php echo number_format($plat['prix'], 0, ',', ' '); ?> FCFA</p>
                        </div>
                        
                        <div class="alert alert-danger">
                            <p><i class="fas fa-exclamation-triangle me-2"></i> Êtes-vous sûr de vouloir supprimer ce plat ?</p>
                            <p class="warning-text mb-0">Cette action est irréversible et supprimera définitivement ce plat du système.</p>
                        </div>
                        
                        <form method="post" action="">
                            <div class="d-flex justify-content-center gap-3 mt-4">
                                <a href="plats.php" class="btn btn-secondary btn-lg">
                                    <i class="fas fa-times me-2"></i> Annuler
                                </a>
                                <button type="submit" name="confirm_delete" class="btn btn-danger btn-lg">
                                    <i class="fas fa-trash me-2"></i> Supprimer définitivement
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
