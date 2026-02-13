<?php
session_start();
require_once '../config/database.php';

// La vérification d'administrateur a été supprimée pour permettre un accès direct

// Vérifier si l'ID de la catégorie est fourni
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error_message'] = "ID de catégorie invalide.";
    header('Location: categories.php');
    exit();
}

$categorie_id = $_GET['id'];

// Connexion à la base de données
$database = new Database();
$db = $database->getConnection();

// Récupérer les informations de la catégorie
$query = "SELECT c.*, (SELECT COUNT(*) FROM plats WHERE categorie_id = c.id) as nb_plats 
          FROM categories c 
          WHERE c.id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $categorie_id);
$stmt->execute();

if ($stmt->rowCount() == 0) {
    $_SESSION['error_message'] = "Catégorie introuvable.";
    header('Location: categories.php');
    exit();
}

$categorie = $stmt->fetch(PDO::FETCH_ASSOC);

// Vérifier si la catégorie contient des plats
if ($categorie['nb_plats'] > 0) {
    $_SESSION['error_message'] = "Impossible de supprimer cette catégorie car elle contient des plats.";
    header('Location: categories.php');
    exit();
}

// Traitement de la suppression
if (isset($_POST['confirm_delete'])) {
    // Suppression dans la base de données
    $query = "DELETE FROM categories WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $categorie_id);
    
    if ($stmt->execute()) {
        $_SESSION['success_message'] = "La catégorie \"" . htmlspecialchars($categorie['nom']) . "\" a été supprimée avec succès.";
    } else {
        $_SESSION['error_message'] = "Erreur lors de la suppression de la catégorie.";
    }
    
    header('Location: categories.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Supprimer une catégorie - GuindoFood Admin</title>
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
        .category-icon {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background-color: #dc3545;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 2rem;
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
                <a href="categories.php" class="btn btn-secondary btn-back">
                    <i class="fas fa-arrow-left me-2"></i> Retour à la liste des catégories
                </a>
                
                <div class="card">
                    <div class="card-header bg-danger text-white">
                        <h4 class="mb-0">Confirmer la suppression</h4>
                    </div>
                    <div class="card-body text-center">
                        <div class="category-icon">
                            <i class="fas fa-list"></i>
                        </div>
                        
                        <h5 class="mb-3">Catégorie: <?php echo htmlspecialchars($categorie['nom']); ?></h5>
                        
                        <?php if (!empty($categorie['description'])): ?>
                        <div class="mb-3">
                            <p><strong>Description:</strong> <?php echo htmlspecialchars($categorie['description']); ?></p>
                        </div>
                        <?php endif; ?>
                        
                        <div class="alert alert-danger">
                            <p><i class="fas fa-exclamation-triangle me-2"></i> Êtes-vous sûr de vouloir supprimer cette catégorie ?</p>
                            <p class="warning-text mb-0">Cette action est irréversible et supprimera définitivement cette catégorie du système.</p>
                        </div>
                        
                        <form method="post" action="">
                            <div class="d-flex justify-content-center gap-3 mt-4">
                                <a href="categories.php" class="btn btn-secondary btn-lg">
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
