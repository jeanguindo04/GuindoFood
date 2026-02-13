<?php
session_start();
require_once 'config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $database = new Database();
    $db = $database->getConnection();
    
    $nom = $_POST['nom'] ?? '';
    $prenom = $_POST['prenom'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    $errors = [];
    
    if (strlen($password) < 8) {
        $errors[] = "Le mot de passe doit contenir au moins 8 caractères";
    }
    
    if ($password !== $confirm_password) {
        $errors[] = "Les mots de passe ne correspondent pas";
    }
    
    // Vérifier si l'email existe déjà
    $stmt = $db->prepare("SELECT COUNT(*) FROM utilisateurs WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetchColumn() > 0) {
        $errors[] = "Cet email est déjà utilisé";
    }
    
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $db->prepare("
            INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role) 
            VALUES (?, ?, ?, ?, 'client')
        ");
        
        if ($stmt->execute([$nom, $prenom, $email, $hashed_password])) {
            // Connecter l'utilisateur automatiquement
            $_SESSION['user_id'] = $db->lastInsertId();
            $_SESSION['user_role'] = 'client';
            $_SESSION['user_name'] = $prenom . ' ' . $nom;
            
            header('Location: dashboard.php');
            exit;
        } else {
            $errors[] = "Une erreur est survenue lors de l'inscription";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription - GuindoFood</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/auth.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-box">
            <div class="auth-header">
                <h2>Inscription</h2>
                <p>Créez votre compte GuindoFood</p>
            </div>
            
            <?php if (!empty($errors)): ?>
            <div class="error-message show">
                <i class="fas fa-exclamation-circle"></i>
                <?php foreach ($errors as $error): ?>
                    <p><?php echo htmlspecialchars($error); ?></p>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            
            <form action="register.php" method="POST">
                <div class="form-group">
                    <input type="text" id="nom" name="nom" required 
                           value="<?php echo isset($_POST['nom']) ? htmlspecialchars($_POST['nom']) : ''; ?>"
                           placeholder="Votre nom">
                </div>
                
                <div class="form-group">
                    <input type="text" id="prenom" name="prenom" required 
                           value="<?php echo isset($_POST['prenom']) ? htmlspecialchars($_POST['prenom']) : ''; ?>"
                           placeholder="Votre prénom">
                </div>
                
                <div class="form-group">
                    <input type="email" id="email" name="email" required 
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                           placeholder="Votre adresse email">
                </div>
                
                <div class="form-group">
                    <input type="password" id="password" name="password" required 
                           placeholder="Choisissez un mot de passe">
                </div>
                
                <div class="form-group">
                    <input type="password" id="confirm_password" name="confirm_password" required 
                           placeholder="Confirmez votre mot de passe">
                </div>
                
                <button type="submit" class="auth-button">
                    Créer mon compte <i class="fas fa-user-plus"></i>
                </button>
            </form>
            
            <div class="auth-links">
                <p>Déjà un compte ? <a href="login.php">Se connecter</a></p>
            </div>
        </div>
    </div>
    
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        // Animation des champs de formulaire
        const inputs = document.querySelectorAll('input');
        inputs.forEach(input => {
            input.addEventListener('focus', () => {
                input.parentElement.style.transform = 'translateX(5px)';
            });
            
            input.addEventListener('blur', () => {
                input.parentElement.style.transform = 'translateX(0)';
            });
        });
    });
    </script>
</body>
</html>
