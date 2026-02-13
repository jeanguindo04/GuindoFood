<?php
session_start();
require_once 'config/database.php';

// Vérifier si le formulaire a été soumis
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: cart.php');
    exit;
}

// Vérifier si le panier n'est pas vide
if (empty($_SESSION['cart'])) {
    header('Location: cart.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();

try {
    // Démarrer une transaction
    $db->beginTransaction();
    
    // Créer la commande
    $stmt = $db->prepare("
        INSERT INTO commandes (
            utilisateur_id, 
            nom_client, 
            email_client, 
            telephone_client, 
            adresse_livraison, 
            instructions_speciales,
            mode_paiement,
            statut,
            montant_total,
            date_commande
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    
    // Calculer le montant total
    $total = 0;
    $plats_commande = [];
    
    $stmt_plat = $db->prepare("SELECT * FROM plats WHERE id = ?");
    foreach ($_SESSION['cart'] as $plat_id => $quantity) {
        $stmt_plat->execute([$plat_id]);
        $plat = $stmt_plat->fetch(PDO::FETCH_ASSOC);
        if ($plat) {
            $sous_total = $plat['prix'] * $quantity;
            $total += $sous_total;
            $plats_commande[] = [
                'id' => $plat['id'],
                'quantity' => $quantity,
                'prix_unitaire' => $plat['prix'],
                'sous_total' => $sous_total
            ];
        }
    }
    
    // Insérer la commande
    $stmt->execute([
        isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null,
        $_POST['nom'],
        $_POST['email'],
        $_POST['telephone'],
        $_POST['adresse'],
        $_POST['instructions'] ?? '',
        $_POST['paiement'],
        'en_attente',
        $total
    ]);
    
    $commande_id = $db->lastInsertId();
    
    // Insérer les détails de la commande
    $stmt = $db->prepare("
        INSERT INTO details_commande (
            commande_id,
            plat_id,
            quantite,
            prix_unitaire,
            sous_total
        ) VALUES (?, ?, ?, ?, ?)
    ");
    
    foreach ($plats_commande as $plat) {
        $stmt->execute([
            $commande_id,
            $plat['id'],
            $plat['quantity'],
            $plat['prix_unitaire'],
            $plat['sous_total']
        ]);
    }
    
    // Valider la transaction
    $db->commit();
    
    // Vider le panier
    unset($_SESSION['cart']);
    
    // Rediriger vers la page de confirmation
    $_SESSION['order_success'] = true;
    $_SESSION['order_id'] = $commande_id;
    header('Location: order_confirmation.php');
    exit;
    
} catch (Exception $e) {
    // En cas d'erreur, annuler la transaction
    $db->rollBack();
    error_log("Erreur commande : " . $e->getMessage());
    
    $_SESSION['order_error'] = "Une erreur est survenue lors du traitement de votre commande. Veuillez réessayer.";
    header('Location: checkout.php');
    exit;
}
