<?php
session_start();
require_once '../config/database.php';
require_once 'config/admin_auth.php';

// Vérifier si l'utilisateur est connecté en tant qu'administrateur
require_admin_auth();

// Connexion à la base de données
$database = new Database();
$db = $database->getConnection();

// Récupérer toutes les catégories pour le formulaire
$query_categories = "SELECT * FROM categories ORDER BY nom";
$stmt_categories = $db->prepare($query_categories);
$stmt_categories->execute();
$categories = $stmt_categories->fetchAll(PDO::FETCH_ASSOC);

// Traitement de l'ajout d'un plat
if (isset($_POST['add_plat'])) {
    $nom = $_POST['nom'];
    $description = $_POST['description'];
    $prix = $_POST['prix'];
    $categorie_id = $_POST['categorie_id'];
    $ingredients = $_POST['ingredients'];
    $est_populaire = isset($_POST['est_populaire']) ? 1 : 0;
    $est_disponible = isset($_POST['est_disponible']) ? 1 : 0;
    $temps_preparation = $_POST['temps_preparation'];
    
    // Gestion de l'upload d'image
    $image_url = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $target_dir = "../assets/images/";
        $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $new_filename = uniqid() . '.' . $file_extension;
        $target_file = $target_dir . $new_filename;
        
        // Vérifier si le dossier existe, sinon le créer
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
            $image_url = 'assets/images/' . $new_filename;
        }
    }
    
    // Insertion dans la base de données
    $query = "INSERT INTO plats (nom, description, prix, image_url, categorie_id, est_populaire, ingredients, est_disponible, temps_preparation) 
              VALUES (:nom, :description, :prix, :image_url, :categorie_id, :est_populaire, :ingredients, :est_disponible, :temps_preparation)";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':nom', $nom);
    $stmt->bindParam(':description', $description);
    $stmt->bindParam(':prix', $prix);
    $stmt->bindParam(':image_url', $image_url);
    $stmt->bindParam(':categorie_id', $categorie_id);
    $stmt->bindParam(':est_populaire', $est_populaire);
    $stmt->bindParam(':ingredients', $ingredients);
    $stmt->bindParam(':est_disponible', $est_disponible);
    $stmt->bindParam(':temps_preparation', $temps_preparation);
    
    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Plat ajouté avec succès.";
    } else {
        $_SESSION['error_message'] = "Erreur lors de l'ajout du plat.";
    }
    
    header('Location: plats.php');
    exit();
}

// Traitement de la mise à jour d'un plat
if (isset($_POST['update_plat'])) {
    $id = $_POST['id'];
    $nom = $_POST['nom'];
    $description = $_POST['description'];
    $prix = $_POST['prix'];
    $categorie_id = $_POST['categorie_id'];
    $ingredients = $_POST['ingredients'];
    $est_populaire = isset($_POST['est_populaire']) ? 1 : 0;
    $est_disponible = isset($_POST['est_disponible']) ? 1 : 0;
    $temps_preparation = $_POST['temps_preparation'];
    
    // Récupérer l'image actuelle
    $query_image = "SELECT image_url FROM plats WHERE id = :id";
    $stmt_image = $db->prepare($query_image);
    $stmt_image->bindParam(':id', $id);
    $stmt_image->execute();
    $current_image = $stmt_image->fetch(PDO::FETCH_ASSOC)['image_url'];
    
    // Gestion de l'upload d'image
    $image_url = $current_image;
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $target_dir = "../assets/images/";
        $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $new_filename = uniqid() . '.' . $file_extension;
        $target_file = $target_dir . $new_filename;
        
        // Vérifier si le dossier existe, sinon le créer
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
            $image_url = 'assets/images/' . $new_filename;
            
            // Supprimer l'ancienne image si elle existe
            if (!empty($current_image) && file_exists("../" . $current_image)) {
                unlink("../" . $current_image);
            }
        }
    }
    
    // Mise à jour dans la base de données
    $query = "UPDATE plats SET 
              nom = :nom, 
              description = :description, 
              prix = :prix, 
              image_url = :image_url, 
              categorie_id = :categorie_id, 
              est_populaire = :est_populaire, 
              ingredients = :ingredients, 
              est_disponible = :est_disponible, 
              temps_preparation = :temps_preparation 
              WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
    $stmt->bindParam(':nom', $nom);
    $stmt->bindParam(':description', $description);
    $stmt->bindParam(':prix', $prix);
    $stmt->bindParam(':image_url', $image_url);
    $stmt->bindParam(':categorie_id', $categorie_id);
    $stmt->bindParam(':est_populaire', $est_populaire);
    $stmt->bindParam(':ingredients', $ingredients);
    $stmt->bindParam(':est_disponible', $est_disponible);
    $stmt->bindParam(':temps_preparation', $temps_preparation);
    
    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Plat mis à jour avec succès.";
    } else {
        $_SESSION['error_message'] = "Erreur lors de la mise à jour du plat.";
    }
    
    header('Location: plats.php');
    exit();
}

// Traitement de la suppression d'un plat
if (isset($_POST['delete_plat'])) {
    $id = $_POST['id'];
    
    // Récupérer l'image actuelle
    $query_image = "SELECT image_url FROM plats WHERE id = :id";
    $stmt_image = $db->prepare($query_image);
    $stmt_image->bindParam(':id', $id);
    $stmt_image->execute();
    $current_image = $stmt_image->fetch(PDO::FETCH_ASSOC)['image_url'];
    
    // Suppression dans la base de données
    $query = "DELETE FROM plats WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
    
    if ($stmt->execute()) {
        // Supprimer l'image si elle existe
        if (!empty($current_image) && file_exists("../" . $current_image)) {
            unlink("../" . $current_image);
        }
        
        $_SESSION['success_message'] = "Plat supprimé avec succès.";
    } else {
        $_SESSION['error_message'] = "Erreur lors de la suppression du plat.";
    }
    
    header('Location: plats.php');
    exit();
}

// Récupérer tous les plats avec leurs catégories
$query = "SELECT p.*, c.nom as categorie_nom 
          FROM plats p 
          LEFT JOIN categories c ON p.categorie_id = c.id 
          ORDER BY p.nom";
$stmt = $db->prepare($query);
$stmt->execute();
$plats = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer un plat spécifique pour l'édition
$plat_to_edit = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $edit_id = $_GET['edit'];
    try {
        $query_edit = "SELECT p.*, c.nom as categorie_nom 
                      FROM plats p 
                      LEFT JOIN categories c ON p.categorie_id = c.id 
                      WHERE p.id = :id";
        $stmt_edit = $db->prepare($query_edit);
        $stmt_edit->bindParam(':id', $edit_id);
        $stmt_edit->execute();
        
        if ($stmt_edit->rowCount() > 0) {
            $plat_to_edit = $stmt_edit->fetch(PDO::FETCH_ASSOC);
        } else {
            // Le plat n'existe pas
            $_SESSION['error_message'] = "Le plat avec l'ID $edit_id n'existe pas.";
            header('Location: plats.php');
            exit();
        }
    } catch (PDOException $e) {
        // Erreur de base de données
        $_SESSION['error_message'] = "Erreur lors de la récupération du plat: " . $e->getMessage();
        header('Location: plats.php');
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Plats - GuindoFood Admin</title>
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
        .product-img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 5px;
        }
        .form-check-input:checked {
            background-color: #198754;
            border-color: #198754;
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
                    <a href="plats.php" class="active">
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
                <h2 class="mb-4">Gestion des Plats</h2>
                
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
                                <h5 class="mb-0"><?php echo $plat_to_edit ? 'Modifier le plat' : 'Ajouter un plat'; ?></h5>
                            </div>
                            <div class="card-body">
                                <form method="post" action="" enctype="multipart/form-data">
                                    <?php if ($plat_to_edit): ?>
                                        <input type="hidden" name="id" value="<?php echo $plat_to_edit['id']; ?>">
                                    <?php endif; ?>
                                    
                                    <div class="mb-3">
                                        <label for="nom" class="form-label">Nom du plat *</label>
                                        <input type="text" class="form-control" id="nom" name="nom" required value="<?php echo $plat_to_edit ? htmlspecialchars($plat_to_edit['nom']) : ''; ?>">
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="description" class="form-label">Description</label>
                                        <textarea class="form-control" id="description" name="description" rows="3"><?php echo $plat_to_edit ? htmlspecialchars($plat_to_edit['description']) : ''; ?></textarea>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="prix" class="form-label">Prix (FCFA) *</label>
                                        <input type="number" class="form-control" id="prix" name="prix" step="1" min="0" required value="<?php echo $plat_to_edit ? floatval($plat_to_edit['prix']) : ''; ?>">
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="categorie_id" class="form-label">Catégorie *</label>
                                        <select class="form-select" id="categorie_id" name="categorie_id" required>
                                            <option value="">Sélectionner une catégorie</option>
                                            <?php foreach ($categories as $categorie): ?>
                                                <option value="<?php echo $categorie['id']; ?>" <?php echo ($plat_to_edit && $plat_to_edit['categorie_id'] == $categorie['id']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($categorie['nom']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="ingredients" class="form-label">Ingrédients</label>
                                        <textarea class="form-control" id="ingredients" name="ingredients" rows="2"><?php echo $plat_to_edit ? htmlspecialchars($plat_to_edit['ingredients']) : ''; ?></textarea>
                                        <small class="text-muted">Séparez les ingrédients par des virgules</small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="temps_preparation" class="form-label">Temps de préparation (min)</label>
                                        <input type="number" class="form-control" id="temps_preparation" name="temps_preparation" min="0" value="<?php echo ($plat_to_edit && !is_null($plat_to_edit['temps_preparation'])) ? intval($plat_to_edit['temps_preparation']) : ''; ?>">
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="image" class="form-label">Image</label>
                                        <?php if ($plat_to_edit && !empty($plat_to_edit['image_url'])): ?>
                                            <div class="mb-2">
                                                <img src="../<?php echo $plat_to_edit['image_url']; ?>" alt="Image actuelle" class="img-thumbnail" style="max-height: 100px;">
                                                <small class="d-block text-muted">Image actuelle</small>
                                            </div>
                                        <?php endif; ?>
                                        <input type="file" class="form-control" id="image" name="image" accept="image/*">
                                        <small class="text-muted">Laissez vide pour conserver l'image actuelle</small>
                                    </div>
                                    
                                    <div class="mb-3 form-check">
                                        <input type="checkbox" class="form-check-input" id="est_populaire" name="est_populaire" <?php echo ($plat_to_edit && isset($plat_to_edit['est_populaire']) && intval($plat_to_edit['est_populaire']) === 1) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="est_populaire">Plat populaire</label>
                                    </div>
                                    
                                    <div class="mb-3 form-check">
                                        <input type="checkbox" class="form-check-input" id="est_disponible" name="est_disponible" <?php echo (!$plat_to_edit || ($plat_to_edit && isset($plat_to_edit['est_disponible']) && intval($plat_to_edit['est_disponible']) === 1)) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="est_disponible">Disponible</label>
                                    </div>
                                    
                                    <div class="d-grid gap-2">
                                        <?php if ($plat_to_edit): ?>
                                            <button type="submit" name="update_plat" class="btn btn-primary">Mettre à jour</button>
                                            <a href="plats.php" class="btn btn-secondary">Annuler</a>
                                        <?php else: ?>
                                            <button type="submit" name="add_plat" class="btn btn-success">Ajouter</button>
                                        <?php endif; ?>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Liste des plats -->
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Liste des plats</h5>
                                <div>
                                    <select id="filter-category" class="form-select form-select-sm">
                                        <option value="">Toutes les catégories</option>
                                        <?php foreach ($categories as $categorie): ?>
                                            <option value="<?php echo $categorie['id']; ?>"><?php echo htmlspecialchars($categorie['nom']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-striped table-hover">
                                        <thead>
                                            <tr>
                                                <th>Image</th>
                                                <th>Nom</th>
                                                <th>Prix</th>
                                                <th>Catégorie</th>
                                                <th>Statut</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($plats as $plat): ?>
                                            <tr class="plat-row" data-category="<?php echo $plat['categorie_id']; ?>">
                                                <td>
                                                    <?php if (!empty($plat['image_url'])): ?>
                                                        <img src="../<?php echo $plat['image_url']; ?>" alt="<?php echo htmlspecialchars($plat['nom']); ?>" class="product-img">
                                                    <?php else: ?>
                                                        <div class="bg-secondary product-img d-flex align-items-center justify-content-center text-white">
                                                            <i class="fas fa-image"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($plat['nom']); ?></td>
                                                <td><?php echo number_format($plat['prix'], 0, ',', ' '); ?> FCFA</td>
                                                <td><?php echo htmlspecialchars($plat['categorie_nom']); ?></td>
                                                <td>
                                                    <?php if ($plat['est_disponible'] == 1): ?>
                                                        <span class="badge bg-success">Disponible</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-danger">Indisponible</span>
                                                    <?php endif; ?>
                                                    
                                                    <?php if ($plat['est_populaire'] == 1): ?>
                                                        <span class="badge bg-warning text-dark">Populaire</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="btn-group">
                                                        <a href="plats.php?edit=<?php echo $plat['id']; ?>" class="btn btn-sm btn-primary">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <a href="delete_plat.php?id=<?php echo $plat['id']; ?>" class="btn btn-sm btn-danger">
                                                            <i class="fas fa-trash"></i>
                                                        </a>
                                                    </div>
                                                    
                                                    <!-- Modal de suppression -->
                                                    <div class="modal fade" id="deleteModal<?php echo $plat['id']; ?>" tabindex="-1" aria-hidden="true">
                                                        <div class="modal-dialog">
                                                            <div class="modal-content">
                                                                <div class="modal-header">
                                                                    <h5 class="modal-title">Confirmer la suppression</h5>
                                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                                </div>
                                                                <div class="modal-body">
                                                                    <p>Êtes-vous sûr de vouloir supprimer le plat "<?php echo htmlspecialchars($plat['nom']); ?>" ?</p>
                                                                    <p class="text-danger"><strong>Attention :</strong> Cette action est irréversible.</p>
                                                                </div>
                                                                <div class="modal-footer">
                                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                                                                    <form method="post" action="">
                                                                        <input type="hidden" name="id" value="<?php echo $plat['id']; ?>">
                                                                        <button type="submit" name="delete_plat" class="btn btn-danger">Supprimer</button>
                                                                    </form>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                            
                                            <?php if (empty($plats)): ?>
                                            <tr>
                                                <td colspan="6" class="text-center">Aucun plat trouvé</td>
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
    <script>
        // Filtrer les plats par catégorie
        document.getElementById('filter-category').addEventListener('change', function() {
            const categoryId = this.value;
            const rows = document.querySelectorAll('.plat-row');
            
            rows.forEach(row => {
                if (!categoryId || row.dataset.category === categoryId) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
    </script>
</body>
</html>
