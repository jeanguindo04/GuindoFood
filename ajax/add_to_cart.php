<?php
session_start();
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
$plat_id = $input['plat_id'] ?? 0;
$quantity = $input['quantity'] ?? 1;

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if ($plat_id > 0) {
    if (isset($_SESSION['cart'][$plat_id])) {
        $_SESSION['cart'][$plat_id] += $quantity;
    } else {
        $_SESSION['cart'][$plat_id] = $quantity;
    }
    
    echo json_encode([
        'success' => true,
        'cartCount' => array_sum($_SESSION['cart'])
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Plat invalide'
    ]);
}
