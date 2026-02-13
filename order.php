<?php
session_start();
require_once 'config/database.php';

if (!isset($_GET['id'])) {
    header('Location: menu.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Récupérer les détails du plat
$stmt = $db->prepare("SELECT p.*, c.nom as categorie_nom FROM plats p LEFT JOIN categories c ON p.categorie_id = c.id WHERE p.id = ?");
$stmt->execute([$_GET['id']]);
$plat = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$plat) {
    header('Location: menu.php');
    exit;
}

// Récupérer les suggestions (plats similaires de la même catégorie)
$stmt = $db->prepare("
    SELECT p.* FROM plats p 
    WHERE p.categorie_id = ? AND p.id != ? 
    ORDER BY p.est_populaire DESC, p.nom ASC 
    LIMIT 4
");
$stmt->execute([$plat['categorie_id'], $plat['id']]);
$suggestions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Vérifier si le plat est dans les favoris de l'utilisateur
$is_favorite = false;
if (isset($_SESSION['user_id'])) {
    $stmt = $db->prepare("SELECT id FROM favoris WHERE utilisateur_id = ? AND plat_id = ?");
    $stmt->execute([$_SESSION['user_id'], $plat['id']]);
    $is_favorite = $stmt->rowCount() > 0;
}

$page_title = $plat['nom'];
$additional_css = ['assets/css/order.css'];
?>
<?php include 'includes/header.php'; ?>

<div class="order-container">
    <div class="plat-details">
        <div class="plat-image">
            <img src="<?php echo htmlspecialchars($plat['image_url']); ?>" 
                 alt="<?php echo htmlspecialchars($plat['nom']); ?>">
            <?php if ($plat['est_populaire']): ?>
            <span class="badge-populaire">
                <i class="fas fa-star"></i> Populaire
            </span>
            <?php endif; ?>
        </div>
        
        <div class="plat-info">
            <nav class="breadcrumb">
                <a href="menu.php">Menu</a> &gt; 
                <a href="menu.php?categorie=<?php echo $plat['categorie_id']; ?>">
                    <?php echo htmlspecialchars($plat['categorie_nom']); ?>
                </a> &gt; 
                <span><?php echo htmlspecialchars($plat['nom']); ?></span>
            </nav>

            <h1><?php echo htmlspecialchars($plat['nom']); ?></h1>
            
            <div class="plat-meta">
                <div class="plat-price"><?php echo number_format($plat['prix'], 0); ?> FCFA</div>
                <?php if ($plat['temps_preparation']): ?>
                <div class="prep-time">
                    <i class="fas fa-clock"></i> 
                    <?php echo $plat['temps_preparation']; ?> min
                </div>
                <?php endif; ?>
                <button id="favorite-btn" class="favorite-btn-large <?php echo $is_favorite ? 'active' : ''; ?>" onclick="toggleFavorite(<?php echo $plat['id']; ?>)">
                    <i class="fas fa-heart"></i> 
                    <span id="favorite-text"><?php echo $is_favorite ? 'Retirer des favoris' : 'Ajouter aux favoris'; ?></span>
                </button>
            </div>

            <p class="plat-description"><?php echo htmlspecialchars($plat['description']); ?></p>
            
            <?php if ($plat['ingredients']): ?>
            <div class="ingredients">
                <h3>Ingrédients</h3>
                <ul>
                    <?php foreach (explode(',', $plat['ingredients']) as $ingredient): ?>
                    <li><?php echo htmlspecialchars(trim($ingredient)); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>
            
            <div class="quantity-selector">
                <button class="quantity-btn minus" onclick="updateQuantity(-1)">-</button>
                <input type="number" id="quantity" class="quantity-input" value="1" min="1" max="10">
                <button class="quantity-btn plus" onclick="updateQuantity(1)">+</button>
            </div>
            
            <button class="add-to-cart" onclick="addToCart(<?php echo $plat['id']; ?>)">
                <i class="fas fa-shopping-cart"></i> Ajouter au panier
            </button>
        </div>
    </div>
    
    <?php if (!empty($suggestions)): ?>
    <section class="suggestions">
        <h2>Vous aimerez aussi</h2>
        <div class="suggestions-slider">
            <div class="suggestions-container">
                <?php foreach ($suggestions as $suggestion): ?>
                <div class="suggestion-card">
                    <img src="<?php echo htmlspecialchars($suggestion['image_url']); ?>" 
                         alt="<?php echo htmlspecialchars($suggestion['nom']); ?>">
                    <?php if ($suggestion['est_populaire']): ?>
                    <span class="badge-populaire">
                        <i class="fas fa-star"></i>
                    </span>
                    <?php endif; ?>
                    <div class="suggestion-info">
                        <h3><?php echo htmlspecialchars($suggestion['nom']); ?></h3>
                        <div class="suggestion-price">
                            <?php echo number_format($suggestion['prix'], 0); ?> FCFA
                        </div>
                        <a href="order.php?id=<?php echo $suggestion['id']; ?>" 
                           class="suggestion-btn">Voir le plat</a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>
</div>

<script>
function updateQuantity(change) {
    const input = document.getElementById('quantity');
    let value = parseInt(input.value) + change;
    value = Math.max(1, Math.min(10, value));
    input.value = value;
}

async function addToCart(platId) {
    const quantity = document.getElementById('quantity').value;
    
    try {
        const response = await fetch('ajax/add_to_cart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                plat_id: platId,
                quantity: quantity
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            // Animation du bouton
            const btn = document.querySelector('.add-to-cart');
            btn.innerHTML = '<i class="fas fa-check"></i> Ajouté au panier';
            btn.style.backgroundColor = '#28a745';
            
            setTimeout(() => {
                btn.innerHTML = '<i class="fas fa-shopping-cart"></i> Ajouter au panier';
                btn.style.backgroundColor = '';
            }, 2000);
            
            // Mettre à jour le compteur du panier dans le header
            if (data.cartCount) {
                const cartCount = document.querySelector('.cart-count');
                if (cartCount) {
                    cartCount.textContent = data.cartCount;
                    cartCount.style.display = 'block';
                }
            }
        }
    } catch (error) {
        console.error('Erreur:', error);
    }
}

// Animation du slider de suggestions
document.addEventListener('DOMContentLoaded', () => {
    const slider = document.querySelector('.suggestions-slider');
    if (slider) {
        let isDown = false;
        let startX;
        let scrollLeft;

        slider.addEventListener('mousedown', (e) => {
            isDown = true;
            slider.style.cursor = 'grabbing';
            startX = e.pageX - slider.offsetLeft;
            scrollLeft = slider.scrollLeft;
        });

        slider.addEventListener('mouseleave', () => {
            isDown = false;
            slider.style.cursor = 'grab';
        });

        slider.addEventListener('mouseup', () => {
            isDown = false;
            slider.style.cursor = 'grab';
        });

        slider.addEventListener('mousemove', (e) => {
            if (!isDown) return;
            e.preventDefault();
            const x = e.pageX - slider.offsetLeft;
            const walk = (x - startX) * 2;
            slider.scrollLeft = scrollLeft - walk;
        });
    }
});

// Fonction pour gérer les favoris
function toggleFavorite(platId) {
    // Vérifier si l'utilisateur est connecté
    <?php if (!isset($_SESSION['user_id'])): ?>
    window.location.href = 'login.php';
    return;
    <?php endif; ?>
    
    const btn = document.getElementById('favorite-btn');
    const textElement = document.getElementById('favorite-text');
    const isFavorite = btn.classList.contains('active');
    const action = isFavorite ? 'remove' : 'add';
    
    fetch('ajax/favorites.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            action: action,
            plat_id: platId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            if (data.isFavorite) {
                btn.classList.add('active');
                textElement.textContent = 'Retirer des favoris';
                showNotification('Plat ajouté aux favoris');
            } else {
                btn.classList.remove('active');
                textElement.textContent = 'Ajouter aux favoris';
                showNotification('Plat retiré des favoris');
            }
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
