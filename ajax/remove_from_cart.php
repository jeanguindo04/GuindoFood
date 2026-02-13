<?php
session_start();
require_once '../config/database.php';
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
$plat_id = $input['plat_id'] ?? 0;

if (!isset($_SESSION['cart']) || $plat_id <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Panier invalide'
    ]);
    exit;
}

// Supprimer l'article
unset($_SESSION['cart'][$plat_id]);

// Calculer le nouveau total
$database = new Database();
$db = $database->getConnection();
$total = 0;

if (!empty($_SESSION['cart'])) {
    $plat_ids = array_keys($_SESSION['cart']);
    $placeholders = str_repeat('?,', count($plat_ids) - 1) . '?';
    
    $stmt = $db->prepare("SELECT id, prix FROM plats WHERE id IN ($placeholders)");
    $stmt->execute($plat_ids);
    $plats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($plats as $plat) {
        $total += $plat['prix'] * $_SESSION['cart'][$plat['id']];
    }
}

echo json_encode([
    'success' => true,
    'newTotal' => $total,
    'isEmpty' => empty($_SESSION['cart'])
]);
