<?php
session_start();
require_once '../config/database.php';
require_once 'config/admin_auth.php';

// Vérifier si l'utilisateur est connecté en tant qu'administrateur
require_admin_auth();

// Connexion à la base de données
$database = new Database();
$db = $database->getConnection();

// Traitement de la mise à jour du rôle d'un utilisateur
if (isset($_POST['update_role'])) {
    $user_id = $_POST['user_id'];
    $nouveau_role = $_POST['nouveau_role'];
    
    // Empêcher la rétrogradation du compte administrateur principal
    if ($user_id == 1 && $nouveau_role != 'admin') {
        $_SESSION['error_message'] = "Impossible de modifier le rôle de l'administrateur principal.";
    } else {
        $query = "UPDATE utilisateurs SET role = :role WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':role', $nouveau_role);
        $stmt->bindParam(':id', $user_id);
        
        if ($stmt->execute()) {
            $_SESSION['success_message'] = "Rôle de l'utilisateur mis à jour avec succès.";
        } else {
            $_SESSION['error_message'] = "Erreur lors de la mise à jour du rôle.";
        }
    }
    
    header('Location: utilisateurs.php');
    exit();
}

// Récupérer tous les utilisateurs
$query = "SELECT u.*, 
          (SELECT COUNT(*) FROM commandes WHERE utilisateur_id = u.id) as nb_commandes
          FROM utilisateurs u 
          ORDER BY u.created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$utilisateurs = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Utilisateurs - GuindoFood Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/user-role.css">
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
        .avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: #6c757d;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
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
                    <a href="reservations.php">
                        <i class="fas fa-calendar-alt me-2"></i> Réservations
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
                <h2 class="mb-4">Gestion des Utilisateurs</h2>
                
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
                        <h5 class="mb-0">Liste des utilisateurs</h5>
                        <div>
                            <select id="filter-role" class="form-select form-select-sm">
                                <option value="">Tous les rôles</option>
                                <option value="admin">Administrateurs</option>
                                <option value="client">Clients</option>
                            </select>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nom</th>
                                        <th>Email</th>
                                        <th>Téléphone</th>
                                        <th>Rôle</th>
                                        <th>Commandes</th>
                                        <th>Date d'inscription</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($utilisateurs as $utilisateur): ?>
                                    <tr class="user-row" data-role="<?php echo $utilisateur['role']; ?>">
                                        <td><?php echo $utilisateur['id']; ?></td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avatar me-2" style="background-color: <?php echo sprintf('#%06X', crc32($utilisateur['email']) & 0xFFFFFF); ?>">
                                                    <?php echo strtoupper(substr($utilisateur['prenom'], 0, 1) . substr($utilisateur['nom'], 0, 1)); ?>
                                                </div>
                                                <?php echo htmlspecialchars($utilisateur['prenom'] . ' ' . $utilisateur['nom']); ?>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($utilisateur['email']); ?></td>
                                        <td><?php echo htmlspecialchars($utilisateur['telephone'] ?: '-'); ?></td>
                                        <td>
                                            <?php if ($utilisateur['role'] == 'admin'): ?>
                                                <span class="badge bg-danger">Administrateur</span>
                                            <?php else: ?>
                                                <span class="badge bg-primary">Client</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($utilisateur['nb_commandes'] > 0): ?>
                                                <a href="index.php?user_id=<?php echo $utilisateur['id']; ?>" class="badge bg-info text-decoration-none">
                                                    <?php echo $utilisateur['nb_commandes']; ?> commande(s)
                                                </a>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">0 commande</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo date('d/m/Y', strtotime($utilisateur['created_at'])); ?></td>
                                        <td>
                                            <div class="btn-group">
                                                <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#roleModal<?php echo $utilisateur['id']; ?>" <?php echo $utilisateur['id'] == $_SESSION['user_id'] ? 'disabled' : ''; ?>>
                                                    <i class="fas fa-user-cog"></i>
                                                </button>
                                                <a href="details_utilisateur.php?id=<?php echo $utilisateur['id']; ?>" class="btn btn-sm btn-info">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </div>
                                            
                                            <!-- Modal pour changer le rôle -->
                                            <div class="modal fade role-modal" id="roleModal<?php echo $utilisateur['id']; ?>" tabindex="-1" aria-hidden="true">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title">Modifier le rôle de <?php echo htmlspecialchars($utilisateur['prenom'] . ' ' . $utilisateur['nom']); ?></h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                        </div>
                                                        <form method="post" action="" class="role-form">
                                                            <div class="modal-body">
                                                                <input type="hidden" name="user_id" value="<?php echo $utilisateur['id']; ?>">
                                                                
                                                                <div class="mb-3">
                                                                    <label for="nouveau_role_<?php echo $utilisateur['id']; ?>" class="form-label fw-bold">Nouveau rôle</label>
                                                                    <select name="nouveau_role" id="nouveau_role_<?php echo $utilisateur['id']; ?>" class="form-select form-select-lg" <?php echo $utilisateur['id'] == 1 ? 'disabled' : ''; ?>>
                                                                        <option value="client" <?php echo $utilisateur['role'] == 'client' ? 'selected' : ''; ?>>Client</option>
                                                                        <option value="admin" <?php echo $utilisateur['role'] == 'admin' ? 'selected' : ''; ?>>Administrateur</option>
                                                                    </select>
                                                                </div>
                                                                
                                                                <div class="mt-4">
                                                                    <div class="role-info p-3 rounded <?php echo $utilisateur['role'] == 'client' ? 'bg-light' : 'd-none'; ?>" id="role-info-client-<?php echo $utilisateur['id']; ?>">
                                                                        <div class="d-flex align-items-center mb-2">
                                                                            <i class="fas fa-user fs-4 me-2 text-primary"></i>
                                                                            <h5 class="mb-0">Rôle Client</h5>
                                                                        </div>
                                                                        <p class="mb-0 text-muted">Accès limité au site. Peut passer des commandes et gérer son profil.</p>
                                                                    </div>
                                                                    
                                                                    <div class="role-info p-3 rounded <?php echo $utilisateur['role'] == 'admin' ? 'bg-light' : 'd-none'; ?>" id="role-info-admin-<?php echo $utilisateur['id']; ?>">
                                                                        <div class="d-flex align-items-center mb-2">
                                                                            <i class="fas fa-user-shield fs-4 me-2 text-danger"></i>
                                                                            <h5 class="mb-0">Rôle Administrateur</h5>
                                                                        </div>
                                                                        <p class="mb-0 text-muted">Accès complet au système. Peut gérer les commandes, les utilisateurs et les produits.</p>
                                                                    </div>
                                                                </div>
                                                                
                                                                <?php if ($utilisateur['id'] == 1): ?>
                                                                    <div class="alert alert-warning mt-3">
                                                                        <i class="fas fa-exclamation-triangle me-2"></i>
                                                                        L'administrateur principal ne peut pas être modifié.
                                                                    </div>
                                                                <?php endif; ?>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                                                                <button type="submit" name="update_role" class="btn btn-primary" <?php echo $utilisateur['id'] == 1 ? 'disabled' : ''; ?>>
                                                                    <i class="fas fa-save me-2"></i> Enregistrer
                                                                </button>
                                                            </div>
                                                        </form>
                                                        
                                                        <script>
                                                            document.getElementById('nouveau_role_<?php echo $utilisateur['id']; ?>').addEventListener('change', function() {
                                                                // Cacher toutes les infos de rôle
                                                                document.querySelectorAll('#roleModal<?php echo $utilisateur['id']; ?> .role-info').forEach(el => {
                                                                    el.classList.add('d-none');
                                                                    el.classList.remove('bg-light');
                                                                });
                                                                
                                                                // Afficher l'info du rôle sélectionné
                                                                const roleInfo = document.getElementById('role-info-' + this.value + '-<?php echo $utilisateur['id']; ?>');
                                                                if (roleInfo) {
                                                                    roleInfo.classList.remove('d-none');
                                                                    roleInfo.classList.add('bg-light');
                                                                }
                                                            });
                                                        </script>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    
                                    <?php if (empty($utilisateurs)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center">Aucun utilisateur trouvé</td>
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
    <script src="../assets/js/user-role.js"></script>
    <script>
        // Filtrer les utilisateurs par rôle
        document.getElementById('filter-role').addEventListener('change', function() {
            const selectedRole = this.value;
            const userRows = document.querySelectorAll('.user-row');
            
            userRows.forEach(row => {
                if (selectedRole === 'all' || row.dataset.role === selectedRole) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
        
        // Notification de succès avec animation
        function showSuccessNotification(message) {
            const notification = document.createElement('div');
            notification.className = 'position-fixed bottom-0 end-0 p-3';
            notification.style.zIndex = '5';
            notification.innerHTML = `
                <div class="toast show" role="alert" aria-live="assertive" aria-atomic="true">
                    <div class="toast-header bg-success text-white">
                        <i class="fas fa-check-circle me-2"></i>
                        <strong class="me-auto">Succès</strong>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast" aria-label="Close"></button>
                    </div>
                    <div class="toast-body">
                        ${message}
                    </div>
                </div>
            `;
            document.body.appendChild(notification);
            
            // Supprimer la notification après 3 secondes
            setTimeout(() => {
                notification.querySelector('.toast').classList.remove('show');
                setTimeout(() => {
                    document.body.removeChild(notification);
                }, 300);
            }, 3000);
        }
        
        // Afficher la notification de succès si présente
        <?php if (isset($_SESSION['success_message'])): ?>
            showSuccessNotification('<?php echo addslashes($_SESSION['success_message']); ?>');
        <?php endif; ?>
    </script>
</body>
</html>
