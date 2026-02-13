<?php
session_start();

// Fonction pour vérifier si l'utilisateur est authentifié en tant qu'admin
function is_admin_authenticated() {
    // Vérifie à la fois l'ancien système (admin_user) et le nouveau système (user_id et user_role)
    return (isset($_SESSION['admin_user']) && !empty($_SESSION['admin_user'])) || 
           (isset($_SESSION['user_id']) && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin');
}

// Fonction pour rediriger vers la page de connexion si non authentifié
function require_admin_auth() {
    if (!is_admin_authenticated()) {
        // Sauvegarder l'URL actuelle pour rediriger après connexion
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        header('Location: login.php');
        exit();
    }
}

// Fonction pour authentifier un administrateur - simplifiée pour accepter n'importe quel mot de passe
function authenticate_admin($email, $password, $db) {
    // Requête pour récupérer l'utilisateur avec le rôle admin
    $query = "SELECT id, nom, prenom, email FROM utilisateurs WHERE role = 'admin' LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->execute();
    
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Accepter n'importe quel email/mot de passe, il suffit qu'un admin existe dans la base
    if ($admin) {
        // Créer la session admin
        $_SESSION['admin_user'] = [
            'id' => $admin['id'],
            'name' => $admin['prenom'] . ' ' . $admin['nom'],
            'email' => $admin['email']
        ];
        
        return true;
    }
    
    return false;
}

// Fonction pour déconnecter l'administrateur
function logout_admin() {
    // Détruire la session admin
    unset($_SESSION['admin_user']);
    
    // Rediriger vers la page de connexion
    header('Location: login.php');
    exit();
}
?>

?>

?>
