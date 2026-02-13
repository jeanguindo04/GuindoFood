<?php
session_start();
require_once 'config/database.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Récupérer les plats favoris
$stmt = $db->prepare("
    SELECT p.* FROM plats p
    JOIN favoris f ON p.id = f.plat_id
    WHERE f.utilisateur_id = ?
    LIMIT 6
");
$stmt->execute([$_SESSION['user_id']]);
$favoris = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer l'historique des commandes
$stmt = $db->prepare("
    SELECT c.*, 
           GROUP_CONCAT(p.nom SEPARATOR ', ') as plats,
           SUM(dc.quantite) as nombre_plats
    FROM commandes c
    LEFT JOIN details_commande dc ON c.id = dc.commande_id
    LEFT JOIN plats p ON dc.plat_id = p.id
    WHERE c.utilisateur_id = ?
    GROUP BY c.id
    ORDER BY c.date_commande DESC
    LIMIT 5
");
$stmt->execute([$_SESSION['user_id']]);
$commandes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer l'historique des réservations
$stmt = $db->prepare("
    SELECT * 
    FROM reservations 
    WHERE email = (SELECT email FROM utilisateurs WHERE id = ?)
    ORDER BY date_reservation DESC
    LIMIT 5
");
$stmt->execute([$_SESSION['user_id']]);
$reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Compte - GuindoFood</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="dashboard-container">
        <h1 class="welcome-message">
            Bonjour, <?php echo htmlspecialchars($_SESSION['user_name']); ?> !
        </h1>

        <section class="favorites-section">
            <h2 class="section-title">Vos Plats Favoris</h2>
            <div class="favorites-grid">
                <?php foreach ($favoris as $plat): ?>
                <div class="favorite-card">
                    <div class="favorite-card-inner">
                        <div class="favorite-front">
                            <img src="<?php echo htmlspecialchars($plat['image_url']); ?>" 
                                 alt="<?php echo htmlspecialchars($plat['nom']); ?>">
                            <div class="info">
                                <h3><?php echo htmlspecialchars($plat['nom']); ?></h3>
                                <p class="price"><?php echo number_format($plat['prix'], 0); ?> FCFA</p>
                            </div>
                        </div>
                        <div class="favorite-back">
                            <h3><?php echo htmlspecialchars($plat['nom']); ?></h3>
                            <p><?php echo htmlspecialchars($plat['description']); ?></p>
                            <p class="ingredients">
                                <?php echo htmlspecialchars($plat['ingredients']); ?>
                            </p>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="orders-section">
            <h2 class="section-title">Historique des Commandes</h2>
            <?php foreach ($commandes as $index => $commande): ?>
            <div class="order-item" style="animation-delay: <?php echo $index * 0.1; ?>s">
                <div class="order-date">
                    <?php echo date('d/m/Y', strtotime($commande['date_commande'])); ?>
                </div>
                <div class="order-details">
                    <strong>Commande #<?php echo $commande['id']; ?></strong>
                    <p><?php echo $commande['nombre_plats']; ?> plats : <?php echo $commande['plats']; ?></p>
                </div>
                <div class="order-status status-<?php echo strtolower($commande['statut']); ?>">
                    <?php
                    $statuts = [
                        'en_attente' => 'En attente',
                        'confirmee' => 'Confirmée',
                        'en_preparation' => 'En préparation',
                        'en_livraison' => 'En livraison',
                        'livree' => 'Livrée',
                        'annulee' => 'Annulée'
                    ];
                    echo $statuts[$commande['statut']] ?? $commande['statut'];
                    ?>
                </div>
            </div>
            <?php endforeach; ?>
        </section>

        <section class="reservations-section">
            <h2 class="section-title">Historique des Réservations</h2>
            <?php if (empty($reservations)): ?>
            <div class="empty-reservations">
                <p>Vous n'avez pas encore effectué de réservation.</p>
                <a href="reservation.php" class="btn-reservation">Réserver une table</a>
            </div>
            <?php else: ?>
            <?php foreach ($reservations as $index => $reservation): ?>
            <div class="reservation-item" style="animation-delay: <?php echo $index * 0.1; ?>s">
                <div class="reservation-date">
                    <?php echo date('d/m/Y', strtotime($reservation['date_reservation'])); ?>
                    à <?php echo $reservation['heure_reservation']; ?>
                </div>
                <div class="reservation-details">
                    <strong><?php echo htmlspecialchars($reservation['nombre_personnes']); ?> <?php echo $reservation['nombre_personnes'] > 1 ? 'personnes' : 'personne'; ?></strong>
                    <?php if (!empty($reservation['message'])): ?>
                    <p class="reservation-message">Message: <?php echo htmlspecialchars($reservation['message']); ?></p>
                    <?php endif; ?>
                </div>
                <div class="reservation-status status-<?php echo strtolower($reservation['statut']); ?>">
                    <?php
                    $statuts = [
                        'en_attente' => 'En attente',
                        'confirmee' => 'Confirmée',
                        'annulee' => 'Annulée'
                    ];
                    echo $statuts[$reservation['statut']] ?? $reservation['statut'];
                    ?>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <a href="logout.php" class="logout-btn">
            <i class="fas fa-sign-out-alt"></i> Déconnexion
        </a>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        // Animation des éléments au scroll
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, { threshold: 0.1 });

        document.querySelectorAll('.order-item, .reservation-item').forEach(item => {
            observer.observe(item);
        });
    });
    </script>
</body>
</html>
