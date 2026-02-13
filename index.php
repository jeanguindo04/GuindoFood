<?php
session_start();
require_once 'config/database.php';

// Connexion à la base de données
$database = new Database();
$db = $database->getConnection();

// Récupérer les plats populaires pour le carrousel
$stmt = $db->prepare("SELECT * FROM plats WHERE est_populaire = true LIMIT 3");
$stmt->execute();
$plats_populaires = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer tous les plats groupés par catégorie
$stmt = $db->prepare("
    SELECT p.*, c.nom as categorie_nom 
    FROM plats p 
    JOIN categories c ON p.categorie_id = c.id 
    ORDER BY c.id, p.nom
");
$stmt->execute();
$plats = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Grouper les plats par catégorie
$plats_par_categorie = [];
foreach ($plats as $plat) {
    $plats_par_categorie[$plat['categorie_nom']][] = $plat;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GuindoFood - Délices Africains</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <!-- Header flottant -->
    <header class="header">
        <a href="index.php">
            <img src="assets/images/logo.svg" alt="GuindoFood Logo" class="logo">
        </a>
        <nav>
            <a href="index.php">Accueil</a>
            <a href="menu.php">Menu</a>
            <a href="reservation.php">Réservation</a>
            <a href="apropos.php">À propos</a>
            <a href="contact.php">Contact</a>

            <?php if (isset($_SESSION['user_id'])): ?>
            <div class="user-menu">
                <div class="user-menu-btn">
                    <i class="fas fa-user-circle"></i>
                    <span><?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="user-menu-content">
                    <a href="dashboard.php" class="user-menu-item">
                        <i class="fas fa-tachometer-alt"></i> Tableau de bord
                    </a>
                    <a href="profile.php" class="user-menu-item">
                        <i class="fas fa-user"></i> Mon Profil
                    </a>
                    <a href="orders.php" class="user-menu-item">
                        <i class="fas fa-receipt"></i> Mes Commandes
                    </a>
                    <a href="favorites.php" class="user-menu-item">
                        <i class="fas fa-heart"></i> Favoris
                    </a>
                    <a href="logout.php" class="user-menu-item">
                        <i class="fas fa-sign-out-alt"></i> Déconnexion
                    </a>
                </div>
            </div>
            <?php else: ?>
            <div class="auth-buttons">
                <a href="login.php" class="auth-btn login">
                    <i class="fas fa-sign-in-alt"></i> Connexion
                </a>
                <a href="register.php" class="auth-btn register">
                    <i class="fas fa-user-plus"></i> Inscription
                </a>
            </div>
            <?php endif; ?>
        </nav>
    </header>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-content">
            <h3>Le meilleur de la cuisine,</h3>
            <h1>Guindo Food</h1>
            <p>Découvrez une expérience culinaire unique au Guindo Food. </p>
            <div class="hero-buttons">
                <a href="menu.php" class="hero-button primary">Voir le Menu</a>
                <a href="contact.php" class="hero-button">Nous Contacter</a>
            </div>
        </div>
    </section>

    <!-- Carrousel -->
    <div class="carousel">
        <?php foreach ($plats_populaires as $plat): ?>
        <div class="carousel-slide">
            <img src="<?php echo htmlspecialchars($plat['image_url']); ?>" 
                 alt="<?php echo htmlspecialchars($plat['nom']); ?>">
            <div class="carousel-caption">
                <h2><?php echo htmlspecialchars($plat['nom']); ?></h2>
                <p><?php echo htmlspecialchars($plat['description']); ?></p>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Sections des plats -->
    <?php foreach ($plats_par_categorie as $categorie => $plats_categorie): ?>
    <section class="food-section">
        <h2><?php echo htmlspecialchars($categorie); ?></h2>
        <div class="food-grid">
            <?php foreach ($plats_categorie as $plat): ?>
            <div class="food-card">
                <img src="<?php echo htmlspecialchars($plat['image_url']); ?>" 
                     alt="<?php echo htmlspecialchars($plat['nom']); ?>">
                <div class="food-card-content">
                    <h3><?php echo htmlspecialchars($plat['nom']); ?></h3>
                    <p class="price"><?php echo number_format($plat['prix'], 0); ?> FCFA</p>
                    <div class="food-card-description">
                        <p><?php echo htmlspecialchars($plat['description']); ?></p>
                        <p class="ingredients">Ingrédients: <?php echo htmlspecialchars($plat['ingredients']); ?></p>
                        <p class="prep-time">Temps de préparation: <?php echo $plat['temps_preparation']; ?> min</p>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endforeach; ?>

    <!-- Footer -->
    <footer>
        <div class="footer-content">
            <div class="footer-section">
                <h3>Liens Rapides</h3>
                <div class="footer-links">
                    <a href="index.php">Accueil</a>
                    <a href="menu.php">Menu</a>
                    <a href="reservation.php">Réservation</a>
                    <a href="apropos.php">À propos</a>
                    <a href="contact.php">Contact</a>
                    <a href="privacy.php">Politique de confidentialité</a>
                </div>
            </div>
            
            <div class="footer-section">
                <h3>Suivez-nous</h3>
                <div class="social-links">
                    <a href="#" target="_blank"><i class="fab fa-facebook"></i></a>
                    <a href="#" target="_blank"><i class="fab fa-instagram"></i></a>
                    <a href="#" target="_blank"><i class="fab fa-twitter"></i></a>
                </div>
            </div>
            
            <div class="footer-section">
                <h3>Contact</h3>
                <div class="footer-links">
                    <p> <i class="fas fa-envelope"></i> Email: guindofood@gmail.com</p>
                    <p> <i class="fas fa-phone"></i> Téléphone: +225 0702444649</p>
                    <p> <i class="fas fa-map-marker-alt"></i> Adresse:Rue T107,206, Abidjan</p>
                </div>
            </div>
        </div>
        
        <div class="copyright">
            2025 GuindoFood - Tous droits réservés
        </div>
    </footer>

    <script src="assets/js/main.js"></script>
    <script>
    // Gestion du menu utilisateur
    document.addEventListener('DOMContentLoaded', () => {
        const userMenu = document.querySelector('.user-menu');
        if (userMenu) {
            const userMenuBtn = userMenu.querySelector('.user-menu-btn');
            
            userMenuBtn.addEventListener('click', () => {
                userMenu.classList.toggle('active');
            });
            
            // Fermer le menu si on clique en dehors
            document.addEventListener('click', (e) => {
                if (!userMenu.contains(e.target)) {
                    userMenu.classList.remove('active');
                }
            });
        }
    });
    </script>
</body>
</html>
