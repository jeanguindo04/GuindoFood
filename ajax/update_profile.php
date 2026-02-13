<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit;
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Valider les données
    $nom = trim($_POST['nom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');
    $adresse = trim($_POST['adresse'] ?? '');
    
    if (empty($nom) || empty($email)) {
        echo json_encode(['success' => false, 'message' => 'Le nom et l\'email sont requis']);
        exit;
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Email invalide']);
        exit;
    }
    
    // Vérifier si l'email existe déjà (sauf pour l'utilisateur actuel)
    $stmt = $db->prepare("SELECT id FROM utilisateurs WHERE email = ? AND id != ?");
    $stmt->execute([$email, $_SESSION['user_id']]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Cet email est déjà utilisé']);
        exit;
    }
    
    // Mettre à jour le profil
    $stmt = $db->prepare("
        UPDATE utilisateurs 
        SET nom = ?, email = ?, telephone = ?, adresse = ?
        WHERE id = ?
    ");
    
    $stmt->execute([
        $nom,
        $email,
        $telephone,
        $adresse,
        $_SESSION['user_id']
    ]);
    
    // Mettre à jour la session
    $_SESSION['user_name'] = $nom;
    
    echo json_encode(['success' => true]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Une erreur est survenue']);
}
