<?php
session_start();
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

// Initialiser le panier s'il n'existe pas
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Récupérer les détails des plats dans le panier
$cart_items = [];
$total = 0;

if (!empty($_SESSION['cart'])) {
    $plat_ids = array_keys($_SESSION['cart']);
    $placeholders = str_repeat('?,', count($plat_ids) - 1) . '?';
    
    $stmt = $db->prepare("SELECT * FROM plats WHERE id IN ($placeholders)");
    $stmt->execute($plat_ids);
    $plats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($plats as $plat) {
        $quantity = $_SESSION['cart'][$plat['id']];
        $cart_items[] = [
            'plat' => $plat,
            'quantity' => $quantity,
            'subtotal' => $plat['prix'] * $quantity
        ];
        $total += $plat['prix'] * $quantity;
    }
}

$page_title = 'Mon Panier';
$additional_css = ['assets/css/cart.css'];
?>
<?php include 'includes/header.php'; ?>

<div class="cart-container">
    <h1 class="cart-title">
        <i class="fas fa-shopping-cart"></i> Mon Panier
    </h1>
    
    <?php if (empty($cart_items)): ?>
    <div class="cart-empty">
        <i class="fas fa-shopping-basket"></i>
        <p>Votre panier est vide</p>
        <a href="menu.php" class="continue-shopping">
            <i class="fas fa-arrow-left"></i> Parcourir le menu
        </a>
    </div>
    <?php else: ?>
    
    <div class="cart-items">
        <?php foreach ($cart_items as $item): ?>
        <div class="cart-item" data-id="<?php echo $item['plat']['id']; ?>">
            <div class="cart-item-image">
                <img src="<?php echo htmlspecialchars($item['plat']['image_url']); ?>" 
                     alt="<?php echo htmlspecialchars($item['plat']['nom']); ?>">
            </div>
            
            <div class="cart-item-details">
                <h3><?php echo htmlspecialchars($item['plat']['nom']); ?></h3>
                <div class="cart-item-price">
                    <?php echo number_format($item['plat']['prix'], 0); ?> FCFA
                </div>
            </div>
            
            <div class="cart-item-quantity">
                <button class="quantity-btn" 
                        onclick="updateCartQuantity(<?php echo $item['plat']['id']; ?>, -1)">-</button>
                <span class="quantity"><?php echo $item['quantity']; ?></span>
                <button class="quantity-btn" 
                        onclick="updateCartQuantity(<?php echo $item['plat']['id']; ?>, 1)">+</button>
            </div>
            
            <button class="cart-item-remove" 
                    onclick="removeFromCart(<?php echo $item['plat']['id']; ?>)">
                <i class="fas fa-trash"></i>
            </button>
        </div>
        <?php endforeach; ?>
    </div>
    
    <div class="cart-summary">
        <div class="cart-total">
            <span class="cart-total-label">Total</span>
            <span class="cart-total-amount"><?php echo number_format($total, 0); ?> FCFA</span>
        </div>
        
        <a href="checkout.php" class="checkout-btn">
            Commander maintenant <i class="fas fa-arrow-right"></i>
        </a>
    </div>
    
    <a href="menu.php" class="continue-shopping">
        <i class="fas fa-arrow-left"></i> Continuer mes achats
    </a>
    <?php endif; ?>
</div>

<script>
async function updateCartQuantity(platId, change) {
    try {
        const response = await fetch('ajax/update_cart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                plat_id: platId,
                change: change
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            // Mettre à jour l'affichage
            const cartItem = document.querySelector(`.cart-item[data-id="${platId}"]`);
            const quantitySpan = cartItem.querySelector('.quantity');
            quantitySpan.textContent = data.newQuantity;
            
            // Mettre à jour le total
            const totalAmount = document.querySelector('.cart-total-amount');
            totalAmount.textContent = `${data.newTotal.toFixed(2)} FCFA`;
            
            // Si la quantité est 0, supprimer l'item
            if (data.newQuantity === 0) {
                removeFromCart(platId);
            }
        }
    } catch (error) {
        console.error('Erreur:', error);
    }
}

async function removeFromCart(platId) {
    const cartItem = document.querySelector(`.cart-item[data-id="${platId}"]`);
    cartItem.classList.add('removing');
    
    try {
        const response = await fetch('ajax/remove_from_cart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                plat_id: platId
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            // Attendre la fin de l'animation avant de supprimer l'élément
            setTimeout(() => {
                cartItem.remove();
                
                // Mettre à jour le total
                const totalAmount = document.querySelector('.cart-total-amount');
                totalAmount.textContent = `${data.newTotal.toFixed(2)} FCFA`;
                
                // Si le panier est vide, afficher le message
                if (data.isEmpty) {
                    location.reload();
                }
            }, 500);
        }
    } catch (error) {
        console.error('Erreur:', error);
    }
}
</script>

<?php include 'includes/footer.php'; ?>
