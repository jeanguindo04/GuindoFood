<?php
session_start();

// Rediriger si non connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'config/database.php';
$database = new Database();
$db = $database->getConnection();

// Récupérer les favoris de l'utilisateur
$stmt = $db->prepare("
    SELECT f.*, p.nom, p.description, p.prix, p.image_url as image, p.categorie_id
    FROM favoris f
    JOIN plats p ON f.plat_id = p.id
    WHERE f.utilisateur_id = ?
    ORDER BY f.date_ajout DESC
");
$stmt->execute([$_SESSION['user_id']]);
$favoris = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Traitement de la suppression d'un favori
if (isset($_GET['action']) && $_GET['action'] === 'supprimer' && isset($_GET['id'])) {
    $plat_id = filter_input(INPUT_GET, 'id', FILTER_SANITIZE_NUMBER_INT);
    
    $stmt = $db->prepare("DELETE FROM favoris WHERE plat_id = ? AND utilisateur_id = ?");
    if ($stmt->execute([$plat_id, $_SESSION['user_id']])) {
        // Redirection pour éviter les soumissions multiples
        header('Location: favorites.php?removed=1');
        exit;
    }
}

// Récupérer les catégories pour l'affichage
$stmt = $db->prepare("SELECT * FROM categories ORDER BY nom");
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Mes Favoris';
?>

<?php include 'includes/header.php'; ?>

<div class="favorites-container">
    <h1>Mes Favoris</h1>
    
    <?php if (isset($_GET['removed'])): ?>
    <div class="alert-success">
        <i class="fas fa-check-circle"></i>
        <p>Le plat a été retiré de vos favoris</p>
    </div>
    <?php endif; ?>
    
    <?php if (isset($_GET['added'])): ?>
    <div class="alert-success">
        <i class="fas fa-check-circle"></i>
        <p>Le plat a été ajouté à vos favoris</p>
    </div>
    <?php endif; ?>
    
    <?php if (empty($favoris)): ?>
    <div class="empty-state">
        <i class="fas fa-heart-broken"></i>
        <p>Vous n'avez pas encore de plats favoris</p>
        <a href="menu.php" class="btn-primary">Découvrir le menu</a>
    </div>
    <?php else: ?>
    <div class="favorites-grid">
        <?php foreach ($favoris as $favori): ?>
        <div class="favorite-card">
            <div class="favorite-image" style="background-image: url('<?php echo htmlspecialchars($favori['image']); ?>')">
                <div class="favorite-actions">
                    <a href="favorites.php?action=supprimer&id=<?php echo $favori['plat_id']; ?>" class="btn-remove" onclick="return ">
                        <i class="fas fa-trash-alt"></i>
                    </a>
                </div>
            </div>
            
            <div class="favorite-content">
                <h3 class="favorite-title"><?php echo htmlspecialchars($favori['nom']); ?></h3>
                
                <div class="favorite-category">
                    <?php 
                    foreach ($categories as $categorie) {
                        if ($categorie['id'] == $favori['categorie_id']) {
                            echo htmlspecialchars($categorie['nom']);
                            break;
                        }
                    }
                    ?>
                </div>
                
                <p class="favorite-description"><?php echo htmlspecialchars($favori['description']); ?></p>
                
                <div class="favorite-footer">
                    <div class="favorite-price"><?php echo number_format($favori['prix'], 0); ?> FCFA</div>
                    
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<style>
.favorites-container {
    max-width: 1200px;
    margin: 100px auto 50px;
    padding: 0 20px;
}

.favorites-container h1 {
    color: var(--text-dark);
    margin-bottom: 2rem;
}

.alert-success {
    display: flex;
    align-items: center;
    gap: 1rem;
    background-color: #d4edda;
    color: #155724;
    padding: 1rem;
    border-radius: 8px;
    margin-bottom: 2rem;
}

.alert-success i {
    font-size: 1.5rem;
}

.empty-state {
    text-align: center;
    padding: 3rem;
    background: white;
    border-radius: 15px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.05);
}

.empty-state i {
    font-size: 4rem;
    color: #ddd;
    margin-bottom: 1rem;
}

.empty-state p {
    color: var(--text-light);
    margin-bottom: 1.5rem;
}

.favorites-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 2rem;
}

.favorite-card {
    background: white;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 5px 15px rgba(0,0,0,0.05);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.favorite-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 30px rgba(0,0,0,0.1);
}

.favorite-image {
    height: 200px;
    background-size: cover;
    background-position: center;
    position: relative;
}

.favorite-actions {
    position: absolute;
    top: 10px;
    right: 10px;
    display: flex;
    gap: 0.5rem;
}

.btn-remove {
    background: rgba(255, 255, 255, 0.9);
    color: #e74c3c;
    width: 36px;
    height: 36px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
}

.btn-remove:hover {
    background: #e74c3c;
    color: white;
}

.favorite-content {
    padding: 1.5rem;
}

.favorite-title {
    font-size: 1.2rem;
    font-weight: 600;
    color: var(--text-dark);
    margin-bottom: 0.5rem;
}

.favorite-category {
    color: var(--primary-red);
    font-size: 0.9rem;
    margin-bottom: 1rem;
}

.favorite-description {
    color: var(--text-light);
    font-size: 0.9rem;
    line-height: 1.5;
    margin-bottom: 1.5rem;
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
    text-overflow: ellipsis;
}

.favorite-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-top: 1px solid #eee;
    padding-top: 1rem;
}

.favorite-price {
    font-weight: 600;
    color: var(--primary-red);
    font-size: 1.1rem;
}

.favorite-buttons {
    display: flex;
    gap: 0.5rem;
}

.btn-view, .btn-add-to-cart {
    padding: 0.5rem 1rem;
    border: none;
    border-radius: 6px;
    font-weight: 600;
    font-size: 0.9rem;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    transition: all 0.3s ease;
}

.btn-view {
    background: #f8f9fa;
    color: var(--text-dark);
}

.btn-add-to-cart {
    background: var(--primary-red);
    color: white;
}

.btn-view:hover, .btn-add-to-cart:hover {
    transform: translateY(-2px);
}

.btn-primary {
    padding: 0.8rem 1.5rem;
    background: var(--primary-red);
    color: white;
    border: none;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    display: inline-block;
}

.btn-primary:hover {
    background: #ff3547;
    transform: translateY(-2px);
}

@media (max-width: 768px) {
    .favorites-grid {
        grid-template-columns: 1fr;
    }
    
    .favorite-footer {
        flex-direction: column;
        align-items: flex-start;
        gap: 1rem;
    }
    
    .favorite-buttons {
        width: 100%;
    }
    
    .btn-view, .btn-add-to-cart {
        flex: 1;
        justify-content: center;
    }
}
</style>

<script>
// Fonction pour ajouter un plat au panier
function addToCart(platId, platNom, platPrix) {
    // Envoyer une requête AJAX pour ajouter au panier
    fetch('ajax/cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            action: 'add',
            plat_id: platId,
            quantite: 1
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Afficher une notification
            showNotification(`${platNom} ajouté au panier`);
            
            // Mettre à jour le compteur du panier
            updateCartCount(data.count);
        }
    })
    .catch(error => {
        console.error('Erreur:', error);
    });
}

// Fonction pour afficher une notification
function showNotification(message) {
    const notification = document.createElement('div');
    notification.className = 'notification';
    notification.innerHTML = `
        <div class="notification-content">
            <i class="fas fa-check-circle"></i>
            <p>${message}</p>
        </div>
    `;
    
    document.body.appendChild(notification);
    
    // Afficher la notification
    setTimeout(() => {
        notification.classList.add('show');
    }, 10);
    
    // Masquer et supprimer la notification après 3 secondes
    setTimeout(() => {
        notification.classList.remove('show');
        setTimeout(() => {
            document.body.removeChild(notification);
        }, 300);
    }, 3000);
}

// Fonction pour mettre à jour le compteur du panier
function updateCartCount(count) {
    const cartCountElement = document.querySelector('.cart-count');
    if (cartCountElement) {
        cartCountElement.textContent = count;
        
        if (count > 0) {
            cartCountElement.classList.add('has-items');
        } else {
            cartCountElement.classList.remove('has-items');
        }
    }
}
</script>

<style>
.notification {
    position: fixed;
    bottom: 20px;
    right: 20px;
    z-index: 1000;
    transform: translateY(100px);
    opacity: 0;
    transition: transform 0.3s ease, opacity 0.3s ease;
}

.notification.show {
    transform: translateY(0);
    opacity: 1;
}

.notification-content {
    display: flex;
    align-items: center;
    gap: 1rem;
    background: white;
    padding: 1rem 1.5rem;
    border-radius: 8px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

.notification-content i {
    color: #28a745;
    font-size: 1.5rem;
}

.notification-content p {
    margin: 0;
    color: var(--text-dark);
}
</style>

<?php include 'includes/footer.php'; ?>
