<?php
// Vérifier si le plat est dans les favoris de l'utilisateur
$is_favorite = false;
if (isset($_SESSION['user_id'])) {
    $check_favorite = $db->prepare("SELECT id FROM favoris WHERE utilisateur_id = ? AND plat_id = ?");
    $check_favorite->execute([$_SESSION['user_id'], $plat['id']]);
    $is_favorite = $check_favorite->rowCount() > 0;
}
?>
<article class="menu-item">
    <div class="menu-item-image-container">
        <img src="<?php echo htmlspecialchars($plat['image_url']); ?>" 
             alt="<?php echo htmlspecialchars($plat['nom']); ?>">
        <button class="favorite-btn <?php echo $is_favorite ? 'active' : ''; ?>" 
                data-id="<?php echo $plat['id']; ?>" 
                onclick="toggleFavorite(<?php echo $plat['id']; ?>)">
            <i class="fas fa-heart"></i>
        </button>
    </div>
    <div class="menu-item-content">
        <h3 class="menu-item-title"><?php echo htmlspecialchars($plat['nom']); ?></h3>
        <p class="menu-item-description">
            <?php echo htmlspecialchars($plat['description']); ?>
        </p>
        <div class="menu-item-price"><?php echo number_format($plat['prix'], 0); ?> FCFA</div>
        <a href="order.php?id=<?php echo $plat['id']; ?>" class="menu-item-btn">
            Commander
        </a>
    </div>
</article>
