<?php
session_start();
require_once 'config/database.php';

// Rediriger si le panier est vide
if (empty($_SESSION['cart'])) {
    header('Location: cart.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Récupérer les détails des plats dans le panier
$plats = [];
$total = 0;

$stmt = $db->prepare("SELECT * FROM plats WHERE id = ?");
foreach ($_SESSION['cart'] as $plat_id => $quantity) {
    $stmt->execute([$plat_id]);
    $plat = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($plat) {
        $plat['quantity'] = $quantity;
        $plat['sous_total'] = $plat['prix'] * $quantity;
        $total += $plat['sous_total'];
        $plats[] = $plat;
    }
}

$page_title = 'Finaliser la commande';
$additional_css = ['/fin/assets/css/checkout.css'];
?>

<?php include 'includes/header.php'; ?>

<div class="checkout-container">
    <div class="checkout-summary">
        <h2>Résumé de votre commande</h2>
        
        <div class="order-items">
            <?php foreach ($plats as $plat): ?>
            <div class="order-item">
                <img src="/fin/<?php echo htmlspecialchars($plat['image_url']); ?>" 
                     alt="<?php echo htmlspecialchars($plat['nom']); ?>">
                <div class="order-item-details">
                    <h3><?php echo htmlspecialchars($plat['nom']); ?></h3>
                    <p class="quantity">Quantité: <?php echo $plat['quantity']; ?></p>
                    <p class="price"><?php echo number_format($plat['prix'], 0); ?> FCFA</p>
                </div>
                <div class="order-item-total">
                    <?php echo number_format($plat['sous_total'], 0); ?> FCFA
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <div class="order-total">
            <span>Total</span>
            <span class="total-amount"><?php echo number_format($total, 0); ?> FCFA</span>
        </div>
    </div>
    
    <div class="checkout-form">
        <h2>Informations de livraison</h2>
        
        <form id="checkout-form" action="process_order.php" method="POST">
            <div class="form-group">
                <label for="nom">Nom complet</label>
                <input type="text" id="nom" name="nom" required>
            </div>
            
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required>
            </div>
            
            <div class="form-group">
                <label for="telephone">Téléphone</label>
                <input type="tel" id="telephone" name="telephone" required>
            </div>
            
            <div class="form-group">
                <label for="adresse">Adresse de livraison</label>
                <textarea id="adresse" name="adresse" required></textarea>
            </div>
            
            <div class="form-group">
                <label for="instructions">Instructions spéciales (optionnel)</label>
                <textarea id="instructions" name="instructions"></textarea>
            </div>
            
            <div class="payment-options">
                <h3>Mode de paiement</h3>
                
                <!-- Paiement à la livraison -->
                <div class="payment-option">
                    <input type="radio" id="paiement-livraison" name="paiement" value="livraison" checked>
                    <label for="paiement-livraison">
                        <i class="fas fa-money-bill-wave"></i>
                        Paiement à la livraison
                    </label>
                </div>
                
                <!-- Orange Money -->
                <div class="payment-option">
                    <input type="radio" id="paiement-orange" name="paiement" value="orange_money" checked>
                    <label for="paiement-orange" class="mobile-payment orange-money">
                        <img src="assets/images/orange.png" alt="Orange Money" class="payment-logo">
                        Orange Money
                    </label>
                </div>
                
                <!-- MTN Mobile Money -->
                <div class="payment-option">
                    <input type="radio" id="paiement-mtn" name="paiement" value="mtn_money" checked>
                    <label for="paiement-mtn" class="mobile-payment mtn-money">
                        <img src="assets/images/mtn.png" alt="MTN Mobile Money" class="payment-logo">
                        MTN Mobile Money
                    </label>
                </div>
                
                <!-- Wave -->
                <div class="payment-option">
                    <input type="radio" id="paiement-wave" name="paiement" value="wave" checked>
                    <label for="paiement-wave" class="mobile-payment wave">
                        <img src="assets/images/wave.jpeg" alt="Wave" class="payment-logo">
                        Wave
                    </label>
                </div>
                
                <!-- Champs pour les paiements mobiles (affichés dynamiquement) -->
                <div id="mobile-payment-fields" class="payment-details" style="display: none;">
                    <div class="form-group">
                        <label for="mobile-number">Numéro de téléphone</label>
                        <input type="tel" id="mobile-number" name="mobile_number" placeholder="Ex: 07XXXXXXXX">
                    </div>
                </div>
            </div>
            
            <button type="submit" class="checkout-btn">
                <i class="fas fa-lock"></i> Commander
            </button>
        </form>
    </div>
</div>

<style>
.checkout-container {
    max-width: 1200px;
    margin: 100px auto 50px;
    padding: 0 20px;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 3rem;
}

.checkout-summary {
    background: white;
    padding: 2rem;
    border-radius: 15px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.05);
}

.checkout-summary h2 {
    color: var(--text-dark);
    margin-bottom: 2rem;
}

.order-items {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.order-item {
    display: grid;
    grid-template-columns: 100px 1fr auto;
    gap: 1rem;
    align-items: center;
    padding-bottom: 1rem;
    border-bottom: 1px solid #eee;
}

.order-item img {
    width: 100px;
    height: 100px;
    object-fit: cover;
    border-radius: 10px;
}

.order-item-details h3 {
    color: var(--text-dark);
    margin-bottom: 0.5rem;
}

.order-item-details .quantity {
    color: var(--text-light);
    font-size: 0.9em;
}

.order-item-details .price {
    color: var(--primary-gold);
    font-weight: 600;
}

.order-item-total {
    color: var(--primary-red);
    font-weight: 600;
    font-size: 1.1em;
}

.order-total {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 2rem;
    padding-top: 1rem;
    border-top: 2px solid #eee;
    font-size: 1.2em;
    font-weight: 600;
}

.total-amount {
    color: var(--primary-red);
    font-size: 1.4em;
}

.checkout-form {
    background: white;
    padding: 2rem;
    border-radius: 15px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.05);
}

.checkout-form h2 {
    color: var(--text-dark);
    margin-bottom: 2rem;
}

.form-group {
    margin-bottom: 1.5rem;
}

.form-group label {
    display: block;
    margin-bottom: 0.5rem;
    color: var(--text-dark);
    font-weight: 500;
}

.form-group input,
.form-group textarea {
    width: 100%;
    padding: 0.8rem;
    border: 2px solid #eee;
    border-radius: 8px;
    font-size: 1em;
    transition: border-color 0.3s ease;
}

.form-group input:focus,
.form-group textarea:focus {
    border-color: var(--primary-red);
    outline: none;
}

.form-group textarea {
    height: 100px;
    resize: vertical;
}

.payment-options {
    margin: 2rem 0;
}

.payment-options h3 {
    color: var(--text-dark);
    margin-bottom: 1rem;
}

.payment-option {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 0.5rem;
}

.checkout-btn {
    width: 100%;
    padding: 1rem;
    background: var(--primary-red);
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 1.1em;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
}

.checkout-btn:hover {
    background: #ff3547;
    transform: translateY(-2px);
}

@media (max-width: 768px) {
    .checkout-container {
        grid-template-columns: 1fr;
    }
}
</style>

<script>
// Gérer l'affichage des champs de paiement mobile
document.addEventListener('DOMContentLoaded', function() {
    const mobilePaymentOptions = ['paiement-orange', 'paiement-mtn', 'paiement-wave'];
    const mobilePaymentFields = document.getElementById('mobile-payment-fields');
    const paymentOptions = document.querySelectorAll('input[name="paiement"]');
    
    // Fonction pour mettre à jour l'affichage des champs de paiement
    function updatePaymentFields() {
        const selectedPayment = document.querySelector('input[name="paiement"]:checked').value;
        
        // Vérifier si c'est un paiement mobile
        if (['orange_money', 'mtn_money', 'wave'].includes(selectedPayment)) {
            mobilePaymentFields.style.display = 'block';
            
            // Mettre à jour le placeholder en fonction du mode de paiement sélectionné
            const mobileNumberInput = document.getElementById('mobile-number');
            switch(selectedPayment) {
                case 'orange_money':
                    mobileNumberInput.placeholder = 'Numéro Orange Money (ex: 07XXXXXXXX)';
                    break;
                case 'mtn_money':
                    mobileNumberInput.placeholder = 'Numéro MTN Mobile Money (ex: 05XXXXXXXX)';
                    break;
                case 'wave':
                    mobileNumberInput.placeholder = 'Numéro Wave (ex: 01XXXXXXXX)';
                    break;
            }
        } else {
            mobilePaymentFields.style.display = 'none';
        }
    }
    
    // Ajouter les écouteurs d'événements pour chaque option de paiement
    paymentOptions.forEach(option => {
        option.addEventListener('change', updatePaymentFields);
    });
    
    // Initialiser l'affichage des champs de paiement au chargement de la page
    updatePaymentFields();
});
</script>

<?php include 'includes/footer.php'; ?>
