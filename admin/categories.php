<?php
session_start();
require_once '../config/database.php';
require_once 'config/admin_auth.php';

// Vérifier si l'utilisateur est connecté en tant qu'administrateur
require_admin_auth();

// Connexion à la base de données
$database = new Database();
$db = $database->getConnection();

// Traitement de l'ajout d'une catégorie
if (isset($_POST['add_categorie'])) {
    $nom = $_POST['nom'];
    $description = $_POST['description'];
    
    $query = "INSERT INTO categories (nom, description) VALUES (:nom, :description)";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':nom', $nom);
    $stmt->bindParam(':description', $description);
    
    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Catégorie ajoutée avec succès.";
    } else {
        $_SESSION['error_message'] = "Erreur lors de l'ajout de la catégorie.";
    }
    
    header('Location: categories.php');
    exit();
}

// Traitement de la mise à jour d'une catégorie
if (isset($_POST['update_categorie'])) {
    $id = $_POST['id'];
    $nom = $_POST['nom'];
    $description = $_POST['description'];
    
    $query = "UPDATE categories SET nom = :nom, description = :description WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
    $stmt->bindParam(':nom', $nom);
    $stmt->bindParam(':description', $description);
    
    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Catégorie mise à jour avec succès.";
    } else {
        $_SESSION['error_message'] = "Erreur lors de la mise à jour de la catégorie.";
    }
    
    header('Location: categories.php');
    exit();
}

// Traitement de la suppression d'une catégorie
if (isset($_POST['delete_categorie'])) {
    $id = $_POST['id'];
    
    // Vérifier si la catégorie contient des plats
    $query_check = "SELECT COUNT(*) as count FROM plats WHERE categorie_id = :id";
    $stmt_check = $db->prepare($query_check);
    $stmt_check->bindParam(':id', $id);
    $stmt_check->execute();
    $result = $stmt_check->fetch(PDO::FETCH_ASSOC);
    
    if ($result['count'] > 0) {
        $_SESSION['error_message'] = "Impossible de supprimer cette catégorie car elle contient des plats.";
    } else {
        $query = "DELETE FROM categories WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        
        if ($stmt->execute()) {
            $_SESSION['success_message'] = "Catégorie supprimée avec succès.";
        } else {
            $_SESSION['error_message'] = "Erreur lors de la suppression de la catégorie.";
        }
    }
    
    header('Location: categories.php');
    exit();
}

// Récupérer toutes les catégories
$query = "SELECT c.*, (SELECT COUNT(*) FROM plats WHERE categorie_id = c.id) as nb_plats 
          FROM categories c 
          ORDER BY c.nom";
$stmt = $db->prepare($query);
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer une catégorie spécifique pour l'édition
$categorie_to_edit = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $edit_id = $_GET['edit'];
    $query_edit = "SELECT * FROM categories WHERE id = :id";
    $stmt_edit = $db->prepare($query_edit);
    $stmt_edit->bindParam(':id', $edit_id);
    $stmt_edit->execute();
    
    if ($stmt_edit->rowCount() > 0) {
        $categorie_to_edit = $stmt_edit->fetch(PDO::FETCH_ASSOC);
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Catégories - GuindoFood Admin</title>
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
                        <i class="fas fa-calendar-alt me-2"></i> Réservations
                    </a>    
                    <a href="plats.php">
                        <i class="fas fa-utensils me-2"></i> Plats
                    </a>
                    <a href="categories.php" class="active">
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
                <h2 class="mb-4">Gestion des Catégories</h2>
                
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
                
                <div class="row">
                    <!-- Formulaire d'ajout/édition -->
                    <div class="col-md-4 mb-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><?php echo $categorie_to_edit ? 'Modifier la catégorie' : 'Ajouter une catégorie'; ?></h5>
                            </div>
                            <div class="card-body">
                                <form method="post" action="">
                                    <?php if ($categorie_to_edit): ?>
                                        <input type="hidden" name="id" value="<?php echo $categorie_to_edit['id']; ?>">
                                    <?php endif; ?>
                                    
                                    <div class="mb-3">
                                        <label for="nom" class="form-label">Nom de la catégorie *</label>
                                        <input type="text" class="form-control" id="nom" name="nom" required value="<?php echo $categorie_to_edit ? htmlspecialchars($categorie_to_edit['nom']) : ''; ?>">
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="description" class="form-label">Description</label>
                                        <textarea class="form-control" id="description" name="description" rows="3"><?php echo $categorie_to_edit ? htmlspecialchars($categorie_to_edit['description']) : ''; ?></textarea>
                                    </div>
                                    
                                    <div class="d-grid gap-2">
                                        <?php if ($categorie_to_edit): ?>
                                            <button type="submit" name="update_categorie" class="btn btn-primary">Mettre à jour</button>
                                            <a href="categories.php" class="btn btn-secondary">Annuler</a>
                                        <?php else: ?>
                                            <button type="submit" name="add_categorie" class="btn btn-success">Ajouter</button>
                                        <?php endif; ?>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Liste des catégories -->
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Liste des catégories</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-striped table-hover">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Nom</th>
                                                <th>Description</th>
                                                <th>Nombre de plats</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($categories as $categorie): ?>
                                            <tr>
                                                <td><?php echo $categorie['id']; ?></td>
                                                <td><?php echo htmlspecialchars($categorie['nom']); ?></td>
                                                <td>
                                                    <?php 
                                                    if (strlen($categorie['description']) > 50) {
                                                        echo htmlspecialchars(substr($categorie['description'], 0, 50)) . '...';
                                                    } else {
                                                        echo htmlspecialchars($categorie['description']);
                                                    }
                                                    ?>
                                                </td>
                                                <td>
                                                    <span class="badge bg-info"><?php echo $categorie['nb_plats']; ?></span>
                                                </td>
                                                <td>
                                                    <div class="btn-group">
                                                        <a href="categories.php?edit=<?php echo $categorie['id']; ?>" class="btn btn-sm btn-primary">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <a href="delete_categorie.php?id=<?php echo $categorie['id']; ?>" class="btn btn-sm btn-danger" <?php echo $categorie['nb_plats'] > 0 ? 'style="pointer-events: none; opacity: 0.6;" tabindex="-1"' : ''; ?>>
                                                            <i class="fas fa-trash"></i>
                                                        </a>
                                                    </div>
                                                    
                                                    <!-- Modal de suppression -->
                                                    <div class="modal fade" id="deleteModal<?php echo $categorie['id']; ?>" tabindex="-1" aria-hidden="true">
                                                        <div class="modal-dialog">
                                                            <div class="modal-content">
                                                                <div class="modal-header">
                                                                    <h5 class="modal-title">Confirmer la suppression</h5>
                                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                                </div>
                                                                <div class="modal-body">
                                                                    <p>Êtes-vous sûr de vouloir supprimer la catégorie "<?php echo htmlspecialchars($categorie['nom']); ?>" ?</p>
                                                                    <p class="text-danger"><strong>Attention :</strong> Cette action est irréversible.</p>
                                                                </div>
                                                                <div class="modal-footer">
                                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                                                                    <form method="post" action="">
                                                                        <input type="hidden" name="id" value="<?php echo $categorie['id']; ?>">
                                                                        <button type="submit" name="delete_categorie" class="btn btn-danger">Supprimer</button>
                                                                    </form>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                            
                                            <?php if (empty($categories)): ?>
                                            <tr>
                                                <td colspan="5" class="text-center">Aucune catégorie trouvée</td>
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
</body>
</html>
