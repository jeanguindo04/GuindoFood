<?php
session_start();
require_once 'config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $database = new Database();
    $db = $database->getConnection();
    
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
        
    $stmt = $db->prepare("SELECT * FROM utilisateurs WHERE email = ?");
        $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
    if ($user && password_verify($password, $user['mot_de_passe'])) {
            $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_name'] = $user['prenom'] . ' ' . $user['nom'];
        
        header('Location: index.php');
        exit;
        } else {
            $error = "Email ou mot de passe incorrect";
        }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - GuindoFood</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/auth.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-box">
            <div class="auth-header">
                <h2>Connexion</h2>
                <p>Accédez à votre compte GuindoFood</p>
            </div>
        
        <?php if (isset($error)): ?>
            <div class="error-message show">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

            <form action="login.php" method="POST">
            <div class="form-group">
                <label for="email">Email</label>
                    <input type="email" id="email" name="email" required 
                           placeholder="Votre adresse email">
            </div>

            <div class="form-group">
                <label for="password">Mot de passe</label>
                    <input type="password" id="password" name="password" required 
                           placeholder="Votre mot de passe">
            </div>

                <button type="submit" class="auth-button">
                    Se connecter <i class="fas fa-arrow-right"></i>
                </button>
        </form>

            <div class="auth-links">
                <p>Pas encore de compte ? <a href="register.php">S'inscrire</a></p>
                <p><a href="forgot-password.php">Mot de passe oublié ?</a></p>
            </div>
        </div>
    </div>
</body>
</html>
