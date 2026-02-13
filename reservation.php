<?php
$page_title = "Réservation";
require_once 'includes/header.php';
require_once 'config/database.php';

// Initialiser la connexion à la base de données
$database = new Database();
$pdo = $database->getConnection();

$success_message = '';
$error_message = '';

// Traitement du formulaire de réservation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupération des données du formulaire
    $nom = filter_input(INPUT_POST, 'nom', FILTER_SANITIZE_STRING);
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $telephone = filter_input(INPUT_POST, 'telephone', FILTER_SANITIZE_STRING);
    $date_reservation = filter_input(INPUT_POST, 'date_reservation', FILTER_SANITIZE_STRING);
    $heure_reservation = filter_input(INPUT_POST, 'heure_reservation', FILTER_SANITIZE_STRING);
    $nombre_personnes = filter_input(INPUT_POST, 'nombre_personnes', FILTER_SANITIZE_NUMBER_INT);
    $message = filter_input(INPUT_POST, 'message', FILTER_SANITIZE_STRING);

    // Validation des données
    if (empty($nom) || empty($email) || empty($telephone) || empty($date_reservation) || 
        empty($heure_reservation) || empty($nombre_personnes)) {
        $error_message = "Veuillez remplir tous les champs obligatoires.";
    } else {
        try {
            // Insertion dans la base de données
            // Spécifier explicitement toutes les colonnes sauf l'ID qui est auto-incrémenté
            $query = "INSERT INTO reservations (nom, email, telephone, date_reservation, heure_reservation, nombre_personnes, message, statut) 
                      VALUES (:nom, :email, :telephone, :date_reservation, :heure_reservation, :nombre_personnes, :message, 'en_attente')";
            
            $stmt = $pdo->prepare($query);
            $stmt->bindParam(':nom', $nom);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':telephone', $telephone);
            $stmt->bindParam(':date_reservation', $date_reservation);
            $stmt->bindParam(':heure_reservation', $heure_reservation);
            $stmt->bindParam(':nombre_personnes', $nombre_personnes);
            $stmt->bindParam(':message', $message);
            
            if ($stmt->execute()) {
                $success_message = "Votre réservation a été enregistrée avec succès. Nous vous contacterons pour confirmation.";
            } else {
                $error_message = "Une erreur est survenue lors de l'enregistrement de votre réservation.";
            }
        } catch (PDOException $e) {
            $error_message = "Erreur de base de données: " . $e->getMessage();
        }
    }
}

// Heures disponibles pour les réservations
$heures_disponibles = [
    '11:30', '12:00', '12:30', '13:00', '13:30', '14:00', '14:30', '15:00', '15:30', '16:00', '16:30', '17:00', '17:30', '18:00', '18:30', '19:00', '19:30', '20:00', '20:30', '21:00', '21:30', '22:00', '22:30', '23:00', '23:30',
];

// Date minimum (aujourd'hui)
$date_min = date('Y-m-d');
// Date maximum (6 mois à partir d'aujourd'hui)
$date_max = date('Y-m-d', strtotime('+60 months'));
?>

<main class="reservation-container">
    <section class="reservation-hero">
        <div class="reservation-hero-content">
            <h1>Réservez votre table</h1>
            <p>Profitez d'une expérience culinaire unique dans notre restaurant</p>
        </div>
    </section>

    <section class="reservation-form-section">
        <div class="container">
            <div class="reservation-info">
                <div class="reservation-details">
                    <h2>Informations de réservation</h2>
                    <p>Pour garantir votre table, veuillez remplir le formulaire ci-dessous. Nous vous contacterons pour confirmer votre réservation.</p>
                    
                    <div class="restaurant-hours">
                        <h3>Heures d'ouverture</h3>
                        <ul>
                            <li><strong>Lundi - Vendredi:</strong> 11h30 - 22h30</li>
                            <li><strong>Samedi - Dimanche:</strong> 11h30 - 00h30</li>
                        </ul>
                    </div>
                    
                    <div class="contact-info">
                        <h3>Contact</h3>
                        <p><i class="fas fa-phone"></i> +2250702444649</p>
                        <p><i class="fas fa-envelope"></i> guindofood@gmail.com</p>
                        <p><i class="fas fa-map-marker-alt"></i> Rue T107,206, Abidjan</p>
                    </div>
                </div>
                
                <div class="reservation-form-container">
                    <?php if (!empty($success_message)): ?>
                        <div class="alert alert-success">
                            <?php echo $success_message; ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($error_message)): ?>
                        <div class="alert alert-danger">
                            <?php echo $error_message; ?>
                        </div>
                    <?php endif; ?>
                    
                    <form class="reservation-form" method="POST" action="">
                        <div class="form-group">
                            <label for="nom">Nom complet *</label>
                            <input type="text" id="nom" name="nom" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email *</label>
                            <input type="email" id="email" name="email" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="telephone">Téléphone *</label>
                            <input type="tel" id="telephone" name="telephone" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="date_reservation">Date *</label>
                            <input type="date" id="date_reservation" name="date_reservation" 
                                   min="<?php echo $date_min; ?>" 
                                   max="<?php echo $date_max; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="heure_reservation">Heure *</label>
                            <select id="heure_reservation" name="heure_reservation" required>
                                <option value="">Sélectionnez une heure</option>
                                <?php foreach ($heures_disponibles as $heure): ?>
                                    <option value="<?php echo $heure; ?>"><?php echo $heure; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="nombre_personnes">Nombre de personnes *</label>
                            <select id="nombre_personnes" name="nombre_personnes" required>
                                <?php for ($i = 1; $i <= 10; $i++): ?>
                                    <option value="<?php echo $i; ?>"><?php echo $i; ?> <?php echo $i > 1 ? 'personnes' : 'personne'; ?></option>
                                <?php endfor; ?>
                                <option value="11">Plus de 10 personnes (nous contacter)</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="message">Message (optionnel)</label>
                            <textarea id="message" name="message" rows="4" placeholder="Précisez vos demandes spéciales (allergies, occasion spéciale, etc.)"></textarea>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">Réserver ma table</button>
                    </form>
                </div>
            </div>
        </div>
    </section>
</main>

<style>
.reservation-container {
    width: 100%;
}

.reservation-hero {
    background-image: linear-gradient(rgba(0, 0, 0, 0.6), rgba(0, 0, 0, 0.6)), url('https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?ixlib=rb-1.2.1&auto=format&fit=crop&w=1950&q=80');
    background-size: cover;
    background-position: center;
    color: white;
    padding: 100px 0;
    text-align: center;
}

.reservation-hero-content {
    max-width: 800px;
    margin: 0 auto;
}

.reservation-hero h1 {
    font-size: 3rem;
    margin-bottom: 20px;
}

.reservation-form-section {
    padding: 60px 0;
    background-color: #f9f9f9;
}

.reservation-info {
    display: flex;
    flex-wrap: wrap;
    gap: 40px;
    max-width: 1200px;
    margin: 0 auto;
}

.reservation-details {
    flex: 1;
    min-width: 300px;
}

.reservation-form-container {
    flex: 2;
    min-width: 500px;
    background-color: white;
    padding: 30px;
    border-radius: 8px;
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
}

.restaurant-hours, .contact-info {
    margin-top: 30px;
}

.restaurant-hours ul {
    list-style-type: none;
    padding: 0;
}

.restaurant-hours li, .contact-info p {
    margin-bottom: 10px;
}

.reservation-form {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.form-group {
    margin-bottom: 15px;
}

.form-group label {
    display: block;
    margin-bottom: 5px;
    font-weight: bold;
}

.form-group input, .form-group select, .form-group textarea {
    width: 100%;
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 1rem;
}

.form-group textarea {
    resize: vertical;
}

.form-group:nth-child(7) {
    grid-column: span 2;
}

.btn-primary {
    grid-column: span 2;
    background-color: var(--primary-color);
    color: white;
    border: none;
    padding: 12px 20px;
    font-size: 1rem;
    border-radius: 4px;
    cursor: pointer;
    transition: background-color 0.3s;
}

.btn-primary:hover {
    background-color: var(--secondary-color);
}

.alert {
    padding: 15px;
    margin-bottom: 20px;
    border-radius: 4px;
}

.alert-success {
    background-color: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.alert-danger {
    background-color: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

@media (max-width: 768px) {
    .reservation-form {
        grid-template-columns: 1fr;
    }
    
    .form-group:nth-child(7), .btn-primary {
        grid-column: span 1;
    }
    
    .reservation-form-container {
        min-width: 100%;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?>
