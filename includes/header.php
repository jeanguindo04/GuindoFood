<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - ' : ''; ?>GuindoFood</title>
    <link rel="stylesheet" href="/fin/assets/css/style.css">
    <?php if (isset($additional_css)): ?>
        <?php foreach ($additional_css as $css): ?>
            <link rel="stylesheet" href="<?php echo $css; ?>">
        <?php endforeach; ?>
    <?php endif; ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <header class="header">
        <a href="/fin/index.php">
            <img src="/fin/assets/images/logo.svg" alt="GuindoFood Logo" class="logo">
        </a>
        <nav>
            <a href="/fin/index.php">Accueil</a>
            <a href="/fin/menu.php">Menu</a>
            <a href="/fin/reservation.php">Réservation</a>
            <a href="/fin/apropos.php">À propos</a>
            <a href="/fin/contact.php">Contact</a>
            
            <a href="/fin/cart.php" class="cart-btn">
                <i class="fas fa-shopping-cart"></i>
                <?php if (!empty($_SESSION['cart'])): ?>
                <span class="cart-count"><?php echo array_sum($_SESSION['cart']); ?></span>
                <?php endif; ?>
            </a>
            
            <?php if (isset($_SESSION['user_id'])): ?>
            <div class="user-menu">
                <div class="user-menu-btn">
                    <i class="fas fa-user-circle"></i>
                    <span><?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="user-menu-content">
                    <a href="/fin/dashboard.php" class="user-menu-item">
                        <i class="fas fa-tachometer-alt"></i> Tableau de bord
                    </a>
                    <a href="/fin/profile.php" class="user-menu-item">
                        <i class="fas fa-user"></i> Mon Profil
                    </a>
                    <a href="/fin/orders.php" class="user-menu-item">
                        <i class="fas fa-receipt"></i> Mes Commandes
                    </a>
                    <a href="/fin/favorites.php" class="user-menu-item">
                        <i class="fas fa-heart"></i> Favoris
                    </a>
                    <a href="/fin/logout.php" class="user-menu-item">
                        <i class="fas fa-sign-out-alt"></i> Déconnexion
                    </a>
                </div>
            </div>
            <?php else: ?>
            <div class="auth-buttons">
                <a href="/fin/login.php" class="auth-btn login">
                    <i class="fas fa-sign-in-alt"></i> Connexion
                </a>
                <a href="/fin/register.php" class="auth-btn register">
                    <i class="fas fa-user-plus"></i> Inscription
                </a>
            </div>
            <?php endif; ?>
        </nav>
    </header>

    <style>
    .cart-btn {
        position: relative;
        margin-right: 20px;
        font-size: 1.2em;
        color: var(--light-color);
        text-decoration: none;
        transition: color 0.3s;
    }

    .cart-btn:hover {
        color: var(--secondary-color);
    }

    .cart-count {
        position: absolute;
        top: -8px;
        right: -12px;
        background-color: #ff4757;
        color: white;
        font-size: 0.7em;
        padding: 2px 6px;
        border-radius: 50%;
        min-width: 18px;
        height: 18px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
    }
    </style>
