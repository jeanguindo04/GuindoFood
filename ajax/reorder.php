<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
if (!isset($data['commande_id'])) {
    echo json_encode(['success' => false, 'message' => 'ID de commande manquant']);
    exit;
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Récupérer les détails de la commande
    $stmt = $db->prepare("
        SELECT plat_id, quantite 
        FROM details_commande 
        WHERE commande_id = ?
    ");
    $stmt->execute([$data['commande_id']]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($items)) {
        echo json_encode(['success' => false, 'message' => 'Commande non trouvée']);
        exit;
    }
    
    // Réinitialiser le panier
    $_SESSION['cart'] = [];
    
    // Ajouter les items au panier
    foreach ($items as $item) {
        $_SESSION['cart'][$item['plat_id']] = $item['quantite'];
    }
    
    echo json_encode(['success' => true]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Une erreur est survenue']);
}
