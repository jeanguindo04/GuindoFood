<?php
session_start();

// Rediriger si non connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'config/database.php';
$database = new Database();
$db = $database->getConnection();

// Récupérer les informations de l'utilisateur
$stmt = $db->prepare("SELECT * FROM utilisateurs WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$page_title = 'Mon Profil';
?>

<?php include 'includes/header.php'; ?>

<div class="profile-container">
    <div class="profile-header">
        <div class="profile-avatar">
            <?php if ($user['avatar_url']): ?>
            <img src="<?php echo htmlspecialchars($user['avatar_url']); ?>" alt="Avatar">
            <?php else: ?>
            <div class="avatar-placeholder">
                <?php echo strtoupper(substr($user['nom'], 0, 1)); ?>
            </div>
            <?php endif; ?>
        </div>
        
        <div class="profile-title">
            <h1>Mon Profil</h1>
            <p>Gérez vos informations personnelles</p>
        </div>
    </div>
    
    <div class="profile-content">
        <form id="profile-form" class="profile-form" method="POST" action="ajax/update_profile.php">
            <div class="form-group">
                <label for="nom">Nom complet</label>
                <input type="text" id="nom" name="nom" 
                       value="<?php echo htmlspecialchars($user['nom']); ?>" 
                       readonly>
                <button type="button" class="btn-edit" onclick="toggleEdit(this)">
                    <i class="fas fa-pen"></i>
                </button>
            </div>
            
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" 
                       value="<?php echo htmlspecialchars($user['email']); ?>" 
                       readonly>
                <button type="button" class="btn-edit" onclick="toggleEdit(this)">
                    <i class="fas fa-pen"></i>
                </button>
            </div>
            
            <div class="form-group">
                <label for="telephone">Téléphone</label>
                <input type="tel" id="telephone" name="telephone" 
                       value="<?php echo htmlspecialchars($user['telephone'] ?? ''); ?>" 
                       readonly>
                <button type="button" class="btn-edit" onclick="toggleEdit(this)">
                    <i class="fas fa-pen"></i>
                </button>
            </div>
            
            <div class="form-group">
                <label for="adresse">Adresse de livraison par défaut</label>
                <textarea id="adresse" name="adresse" readonly><?php 
                    echo htmlspecialchars($user['adresse'] ?? ''); 
                ?></textarea>
                <button type="button" class="btn-edit" onclick="toggleEdit(this)">
                    <i class="fas fa-pen"></i>
                </button>
            </div>
            
            <div class="form-actions hidden">
                <button type="submit" class="btn-save">
                    <i class="fas fa-check"></i> Enregistrer
                </button>
                <button type="button" class="btn-cancel" onclick="cancelEdit()">
                    <i class="fas fa-times"></i> Annuler
                </button>
            </div>
        </form>
        
        <div class="profile-security">
            <h2>Sécurité</h2>
            <button type="button" class="btn-change-password" onclick="showPasswordModal()">
                <i class="fas fa-lock"></i> Changer le mot de passe
            </button>
        </div>
    </div>
</div>

<!-- Modal changement mot de passe -->
<div id="password-modal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="hidePasswordModal()">&times;</span>
        <h2>Changer le mot de passe</h2>
        
        <form id="password-form" method="POST" action="ajax/update_password.php">
            <div class="form-group">
                <label for="current_password">Mot de passe actuel</label>
                <input type="password" id="current_password" name="current_password" required>
            </div>
            
            <div class="form-group">
                <label for="new_password">Nouveau mot de passe</label>
                <input type="password" id="new_password" name="new_password" required>
            </div>
            
            <div class="form-group">
                <label for="confirm_password">Confirmer le mot de passe</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn-save">
                    <i class="fas fa-check"></i> Confirmer
                </button>
            </div>
        </form>
    </div>
</div>

<style>
.profile-container {
    max-width: 800px;
    margin: 100px auto 50px;
    padding: 0 20px;
}

.profile-header {
    display: flex;
    align-items: center;
    gap: 2rem;
    margin-bottom: 3rem;
}

.profile-avatar {
    width: 100px;
    height: 100px;
    border-radius: 50%;
    overflow: hidden;
    background: var(--background-light);
}

.profile-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.avatar-placeholder {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: var(--primary-red);
    color: white;
    font-size: 2.5em;
    font-weight: 600;
}

.profile-title h1 {
    color: var(--text-dark);
    margin-bottom: 0.5rem;
}

.profile-title p {
    color: var(--text-light);
}

.profile-content {
    background: white;
    border-radius: 15px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.05);
    padding: 2rem;
}

.profile-form {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.form-group {
    position: relative;
}

.form-group label {
    display: block;
    margin-bottom: 0.5rem;
    color: var(--text-dark);
    font-weight: 500;
}

.form-group input,
.form-group textarea {
    width: 100%;
    padding: 0.8rem;
    border: 2px solid #eee;
    border-radius: 8px;
    font-size: 1em;
    transition: all 0.3s ease;
}

.form-group input:not([readonly]),
.form-group textarea:not([readonly]) {
    border-color: var(--primary-red);
    background: white;
    animation: slideDown 0.3s ease;
}

.form-group textarea {
    height: 100px;
    resize: vertical;
}

.btn-edit {
    position: absolute;
    right: 10px;
    top: 35px;
    background: none;
    border: none;
    color: var(--text-light);
    cursor: pointer;
    transition: all 0.3s ease;
}

.btn-edit:hover {
    color: var(--primary-red);
    transform: scale(1.1);
}

.form-actions {
    display: flex;
    gap: 1rem;
    margin-top: 2rem;
    opacity: 0;
    transform: translateY(20px);
    transition: all 0.3s ease;
}

.form-actions.show {
    opacity: 1;
    transform: translateY(0);
}

.btn-save,
.btn-cancel,
.btn-change-password {
    padding: 0.8rem 1.5rem;
    border: none;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.btn-save {
    background: var(--primary-red);
    color: white;
}

.btn-save:hover {
    background: #ff3547;
    transform: translateY(-2px);
}

.btn-cancel {
    background: #eee;
    color: var(--text-dark);
}

.btn-cancel:hover {
    background: #e0e0e0;
}

.profile-security {
    margin-top: 3rem;
    padding-top: 2rem;
    border-top: 1px solid #eee;
}

.profile-security h2 {
    color: var(--text-dark);
    margin-bottom: 1rem;
}

.btn-change-password {
    background: #f8f9fa;
    color: var(--text-dark);
}

.btn-change-password:hover {
    background: #e9ecef;
    transform: translateY(-2px);
}

.modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.5);
    z-index: 1000;
}

.modal-content {
    position: relative;
    background: white;
    margin: 100px auto;
    padding: 2rem;
    max-width: 500px;
    border-radius: 15px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

.close {
    position: absolute;
    right: 20px;
    top: 20px;
    font-size: 1.5em;
    cursor: pointer;
    color: var(--text-light);
}

.close:hover {
    color: var(--text-dark);
}

@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.hidden {
    display: none;
}

@media (max-width: 768px) {
    .profile-header {
        flex-direction: column;
        text-align: center;
    }
    
    .profile-content {
        padding: 1.5rem;
    }
}
</style>

<script>
let isEditing = false;

function toggleEdit(button) {
    const formGroup = button.parentElement;
    const input = formGroup.querySelector('input, textarea');
    const formActions = document.querySelector('.form-actions');
    
    if (input.readOnly) {
        input.readOnly = false;
        button.innerHTML = '<i class="fas fa-check"></i>';
        button.style.color = 'var(--primary-red)';
        
        if (!isEditing) {
            formActions.classList.remove('hidden');
            setTimeout(() => formActions.classList.add('show'), 10);
            isEditing = true;
        }
    } else {
        input.readOnly = true;
        button.innerHTML = '<i class="fas fa-pen"></i>';
        button.style.color = '';
    }
}

function cancelEdit() {
    const inputs = document.querySelectorAll('input, textarea');
    const editButtons = document.querySelectorAll('.btn-edit');
    const formActions = document.querySelector('.form-actions');
    
    inputs.forEach(input => {
        input.readOnly = true;
        input.value = input.defaultValue;
    });
    
    editButtons.forEach(button => {
        button.innerHTML = '<i class="fas fa-pen"></i>';
        button.style.color = '';
    });
    
    formActions.classList.remove('show');
    setTimeout(() => formActions.classList.add('hidden'), 300);
    isEditing = false;
}

function showPasswordModal() {
    document.getElementById('password-modal').style.display = 'block';
}

function hidePasswordModal() {
    document.getElementById('password-modal').style.display = 'none';
}

// Fermer le modal en cliquant en dehors
window.onclick = function(event) {
    const modal = document.getElementById('password-modal');
    if (event.target == modal) {
        modal.style.display = 'none';
    }
}

// Gestion du formulaire de profil
document.getElementById('profile-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    
    try {
        const formData = new FormData(e.target);
        const response = await fetch(e.target.action, {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            // Réinitialiser l'état d'édition
            cancelEdit();
            
            // Mettre à jour les valeurs par défaut
            const inputs = document.querySelectorAll('input, textarea');
            inputs.forEach(input => {
                input.defaultValue = input.value;
            });
            
            // Afficher un message de succès
            alert('Profil mis à jour avec succès !');
        } else {
            alert(data.message || 'Une erreur est survenue');
        }
    } catch (error) {
        console.error('Erreur:', error);
        alert('Une erreur est survenue');
    }
});

// Gestion du formulaire de mot de passe
document.getElementById('password-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const newPassword = document.getElementById('new_password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    
    if (newPassword !== confirmPassword) {
        alert('Les mots de passe ne correspondent pas');
        return;
    }
    
    try {
        const formData = new FormData(e.target);
        const response = await fetch(e.target.action, {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            hidePasswordModal();
            e.target.reset();
            alert('Mot de passe modifié avec succès !');
        } else {
            alert(data.message || 'Une erreur est survenue');
        }
    } catch (error) {
        console.error('Erreur:', error);
        alert('Une erreur est survenue');
    }
});
</script>

<?php include 'includes/footer.php'; ?>
