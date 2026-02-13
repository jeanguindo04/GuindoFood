<?php
session_start();
header('Content-Type: application/json');

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Vous devez être connecté pour gérer vos favoris']);
    exit;
}

// Vérifier si la requête est en POST et contient des données JSON
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['action']) || !isset($input['plat_id'])) {
    echo json_encode(['success' => false, 'message' => 'Données manquantes']);
    exit;
}

require_once '../config/database.php';
$database = new Database();
$db = $database->getConnection();

$action = $input['action'];
$plat_id = filter_var($input['plat_id'], FILTER_SANITIZE_NUMBER_INT);
$user_id = $_SESSION['user_id'];

// Vérifier si le plat existe
$stmt = $db->prepare("SELECT id FROM plats WHERE id = ?");
$stmt->execute([$plat_id]);
if ($stmt->rowCount() === 0) {
    echo json_encode(['success' => false, 'message' => 'Plat introuvable']);
    exit;
}

switch ($action) {
    case 'add':
        // Vérifier si le plat est déjà dans les favoris
        $stmt = $db->prepare("SELECT id FROM favoris WHERE utilisateur_id = ? AND plat_id = ?");
        $stmt->execute([$user_id, $plat_id]);
        
        if ($stmt->rowCount() > 0) {
            echo json_encode(['success' => true, 'message' => 'Ce plat est déjà dans vos favoris', 'isFavorite' => true]);
            exit;
        }
        
        // Ajouter le plat aux favoris
        $stmt = $db->prepare("INSERT INTO favoris (utilisateur_id, plat_id) VALUES (?, ?)");
        if ($stmt->execute([$user_id, $plat_id])) {
            echo json_encode(['success' => true, 'message' => 'Plat ajouté aux favoris', 'isFavorite' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Erreur lors de l\'ajout aux favoris']);
        }
        break;
        
    case 'remove':
        // Supprimer le plat des favoris
        $stmt = $db->prepare("DELETE FROM favoris WHERE utilisateur_id = ? AND plat_id = ?");
        if ($stmt->execute([$user_id, $plat_id])) {
            echo json_encode(['success' => true, 'message' => 'Plat retiré des favoris', 'isFavorite' => false]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Erreur lors de la suppression des favoris']);
        }
        break;
        
    case 'check':
        // Vérifier si le plat est dans les favoris
        $stmt = $db->prepare("SELECT id FROM favoris WHERE utilisateur_id = ? AND plat_id = ?");
        $stmt->execute([$user_id, $plat_id]);
        $isFavorite = $stmt->rowCount() > 0;
        
        echo json_encode(['success' => true, 'isFavorite' => $isFavorite]);
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Action non reconnue']);
}
?>
