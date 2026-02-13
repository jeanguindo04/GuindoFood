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

// Récupérer l'historique des commandes
$stmt = $db->prepare("
    SELECT c.*, 
           GROUP_CONCAT(CONCAT(dc.quantite, 'x ', p.nom) SEPARATOR ', ') as items
    FROM commandes c
    LEFT JOIN details_commande dc ON c.id = dc.commande_id
    LEFT JOIN plats p ON dc.plat_id = p.id
    WHERE c.utilisateur_id = ?
    GROUP BY c.id
    ORDER BY c.date_commande DESC
");
$stmt->execute([$_SESSION['user_id']]);
$commandes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Historique des commandes';
?>

<?php include 'includes/header.php'; ?>

<div class="historique-container">
    <h1>Historique des commandes</h1>
    
    <?php if (empty($commandes)): ?>
    <div class="empty-state">
        <i class="fas fa-receipt"></i>
        <p>Vous n'avez pas encore passé de commande</p>
        <a href="menu.php" class="btn-primary">Voir le menu</a>
    </div>
    <?php else: ?>
    <div class="commandes-list">
        <?php foreach ($commandes as $commande): ?>
        <div class="commande-card">
            <div class="commande-header">
                <div class="commande-info">
                    <span class="commande-number">#<?php echo str_pad($commande['id'], 6, '0', STR_PAD_LEFT); ?></span>
                    <span class="commande-date">
                        <?php echo date('d/m/Y H:i', strtotime($commande['date_commande'])); ?>
                    </span>
                </div>
                <div class="commande-status <?php echo $commande['statut']; ?>">
                    <?php
                    $status_text = [
                        'en_attente' => 'En attente',
                        'confirmee' => 'Confirmée',
                        'en_preparation' => 'En préparation',
                        'en_livraison' => 'En livraison',
                        'livree' => 'Livrée',
                        'annulee' => 'Annulée'
                    ];
                    echo $status_text[$commande['statut']] ?? $commande['statut'];
                    ?>
                </div>
            </div>
            
            <div class="commande-content">
                <div class="commande-items">
                    <?php echo htmlspecialchars($commande['items']); ?>
                </div>
                
                <div class="commande-details">
                    <div class="delivery-info">
                        <strong>Livraison :</strong><br>
                        <?php echo htmlspecialchars($commande['adresse_livraison']); ?>
                    </div>
                    
                    <div class="price-info">
                        <strong>Total :</strong>
                        <?php echo number_format($commande['montant_total'], 0); ?> FCFA
                    </div>
                </div>
            </div>
            
            <div class="commande-actions">
                <button class="btn-reorder" onclick="reorderItems(<?php echo $commande['id']; ?>)">
                    <i class="fas fa-redo"></i> Commander à nouveau
                </button>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<style>
.historique-container {
    max-width: 1000px;
    margin: 100px auto 50px;
    padding: 0 20px;
}

.historique-container h1 {
    color: var(--text-dark);
    margin-bottom: 2rem;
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

.commandes-list {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.commande-card {
    background: white;
    border-radius: 15px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.05);
    overflow: hidden;
}

.commande-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1.5rem;
    background: #f8f9fa;
    border-bottom: 1px solid #eee;
}

.commande-info {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.commande-number {
    font-weight: 600;
    color: var(--primary-red);
}

.commande-date {
    color: var(--text-light);
    font-size: 0.9em;
}

.commande-status {
    padding: 0.5rem 1rem;
    border-radius: 20px;
    font-size: 0.9em;
    font-weight: 500;
    animation: pulse 2s infinite;
}

.commande-status.en_attente {
    background: #ffeaa7;
    color: #fdcb6e;
}

.commande-status.confirmee {
    background: #74b9ff;
    color: #0984e3;
}

.commande-status.en_preparation {
    background: #81ecec;
    color: #00cec9;
}

.commande-status.en_livraison {
    background: #a8e6cf;
    color: #3d9970;
}

.commande-status.livree {
    background: #b8e994;
    color: #6ab04c;
}

.commande-status.annulee {
    background: #fab1a0;
    color: #d63031;
}

.commande-content {
    padding: 1.5rem;
}

.commande-items {
    color: var(--text-dark);
    margin-bottom: 1rem;
    line-height: 1.6;
}

.commande-details {
    display: grid;
    grid-template-columns: 1fr auto;
    gap: 2rem;
    margin-top: 1.5rem;
    padding-top: 1.5rem;
    border-top: 1px solid #eee;
}

.delivery-info {
    color: var(--text-light);
    font-size: 0.9em;
    line-height: 1.6;
}

.price-info {
    text-align: right;
    color: var(--primary-red);
    font-size: 1.2em;
}

.commande-actions {
    padding: 1.5rem;
    background: #f8f9fa;
    border-top: 1px solid #eee;
    text-align: right;
}

.btn-reorder {
    padding: 0.8rem 1.5rem;
    background: var(--primary-red);
    color: white;
    border: none;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    animation: pulse-light 2s infinite;
}

.btn-reorder:hover {
    background: #ff3547;
    transform: translateY(-2px);
}

@keyframes pulse {
    0% {
        transform: scale(1);
    }
    50% {
        transform: scale(1.05);
    }
    100% {
        transform: scale(1);
    }
}

@keyframes pulse-light {
    0% {
        box-shadow: 0 0 0 0 rgba(255, 71, 87, 0.4);
    }
    70% {
        box-shadow: 0 0 0 10px rgba(255, 71, 87, 0);
    }
    100% {
        box-shadow: 0 0 0 0 rgba(255, 71, 87, 0);
    }
}

@media (max-width: 768px) {
    .commande-details {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    
    .price-info {
        text-align: left;
    }
}
</style>

<script>
async function reorderItems(commandeId) {
    try {
        const response = await fetch('ajax/reorder.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ commande_id: commandeId })
        });
        
        const data = await response.json();
        
        if (data.success) {
            window.location.href = 'cart.php';
        }
    } catch (error) {
        console.error('Erreur:', error);
    }
}
</script>

<?php include 'includes/footer.php'; ?>
