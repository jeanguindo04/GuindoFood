<?php
session_start();

// Rediriger si pas de confirmation de commande
if (!isset($_SESSION['order_success']) || !isset($_SESSION['order_id'])) {
    header('Location: menu.php');
    exit;
}

$order_id = $_SESSION['order_id'];

// Nettoyer les variables de session
unset($_SESSION['order_success']);
unset($_SESSION['order_id']);

$page_title = 'Confirmation de commande';
$additional_css = ['assets/css/confirmation.css'];
?>

<?php include 'includes/header.php'; ?>

<div class="confirmation-container">
    <div class="confirmation-card">
        <div class="success-icon">
            <i class="fas fa-check-circle"></i>
        </div>
        
        <h1>Commande confirmée !</h1>
        
        <p class="order-number">
            Numéro de commande : <strong>#<?php echo str_pad($order_id, 6, '0', STR_PAD_LEFT); ?></strong>
        </p>
        
        <p class="confirmation-message">
            Merci pour votre commande ! Nous avons bien reçu votre demande et nous la préparons avec soin.
            Vous recevrez bientôt un email de confirmation avec les détails de votre commande.
        </p>
        
        <div class="estimated-time">
            <i class="fas fa-clock"></i>
            <span>Temps de livraison estimé : 30-45 minutes</span>
        </div>
        
        <div class="confirmation-actions">
            <a href="menu.php" class="action-btn continue-shopping">
                <i class="fas fa-utensils"></i>
                Retour au menu
            </a>
            <?php if (isset($_SESSION['user_id'])): ?>
            <a href="orders.php" class="action-btn view-order">
                <i class="fas fa-receipt"></i>
                Voir mes commandes
            </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
