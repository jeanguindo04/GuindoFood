<?php
require_once 'config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    $sql = "UPDATE utilisateurs 
            SET mot_de_passe = :password 
            WHERE email = :email";
            
    $stmt = $db->prepare($sql);
    $stmt->execute([
        ':password' => '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
        ':email' => 'admin@guindofood.com'
    ]);
    
    if ($stmt->rowCount() > 0) {
        echo "Le mot de passe administrateur a été mis à jour avec succès.\n";
        echo "Vous pouvez maintenant vous connecter avec :\n";
        echo "Email : admin@guindofood.com\n";
        echo "Mot de passe : admin123";
    } else {
        echo "Aucun compte administrateur trouvé. Assurez-vous que la base de données est correctement initialisée.";
    }
} catch (PDOException $e) {
    echo "Erreur lors de la mise à jour : " . $e->getMessage();
}
