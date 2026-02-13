<?php
session_start();
require_once '../config/database.php';
require_once 'config/admin_auth.php';

// Vérifier si l'utilisateur est connecté en tant qu'administrateur
require_admin_auth();

// Connexion à la base de données
$database = new Database();
$db = $database->getConnection();

// Vérifier si l'ID de la réservation est fourni
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error_message'] = "ID de réservation non spécifié.";
    header("Location: reservations.php");
    exit();
}

$reservation_id = filter_input(INPUT_GET, 'id', FILTER_SANITIZE_NUMBER_INT);

// Traitement des actions
if (isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'confirmer') {
        try {
            $stmt = $db->prepare("UPDATE reservations SET statut = 'confirmee' WHERE id = :id");
            $stmt->bindParam(':id', $reservation_id);
            if ($stmt->execute()) {
                $_SESSION['success_message'] = "La réservation a été confirmée avec succès.";
                header("Location: details_reservation.php?id=" . $reservation_id);
                exit();
            }
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Erreur lors de la confirmation: " . $e->getMessage();
        }
    } elseif ($action === 'annuler') {
        try {
            $stmt = $db->prepare("UPDATE reservations SET statut = 'annulee' WHERE id = :id");
            $stmt->bindParam(':id', $reservation_id);
            if ($stmt->execute()) {
                $_SESSION['success_message'] = "La réservation a été annulée avec succès.";
                header("Location: details_reservation.php?id=" . $reservation_id);
                exit();
            }
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Erreur lors de l'annulation: " . $e->getMessage();
        }
    } elseif ($action === 'supprimer') {
        try {
            $stmt = $db->prepare("DELETE FROM reservations WHERE id = :id");
            $stmt->bindParam(':id', $reservation_id);
            if ($stmt->execute()) {
                $_SESSION['success_message'] = "La réservation a été supprimée avec succès.";
                header("Location: reservations.php");
                exit();
            }
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Erreur lors de la suppression: " . $e->getMessage();
        }
    } elseif ($action === 'modifier') {
        // Récupération des données du formulaire
        $nom = filter_input(INPUT_POST, 'nom', FILTER_SANITIZE_STRING);
        $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
        $telephone = filter_input(INPUT_POST, 'telephone', FILTER_SANITIZE_STRING);
        $date_reservation = filter_input(INPUT_POST, 'date_reservation', FILTER_SANITIZE_STRING);
        $heure_reservation = filter_input(INPUT_POST, 'heure_reservation', FILTER_SANITIZE_STRING);
        $nombre_personnes = filter_input(INPUT_POST, 'nombre_personnes', FILTER_SANITIZE_NUMBER_INT);
        $message = filter_input(INPUT_POST, 'message', FILTER_SANITIZE_STRING);
        $statut = filter_input(INPUT_POST, 'statut', FILTER_SANITIZE_STRING);
        
        try {
            $query = "UPDATE reservations SET 
                      nom = :nom, 
                      email = :email, 
                      telephone = :telephone, 
                      date_reservation = :date_reservation, 
                      heure_reservation = :heure_reservation, 
                      nombre_personnes = :nombre_personnes, 
                      message = :message, 
                      statut = :statut 
                      WHERE id = :id";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':nom', $nom);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':telephone', $telephone);
            $stmt->bindParam(':date_reservation', $date_reservation);
            $stmt->bindParam(':heure_reservation', $heure_reservation);
            $stmt->bindParam(':nombre_personnes', $nombre_personnes);
            $stmt->bindParam(':message', $message);
            $stmt->bindParam(':statut', $statut);
            $stmt->bindParam(':id', $reservation_id);
            
            if ($stmt->execute()) {
                $_SESSION['success_message'] = "La réservation a été modifiée avec succès.";
                header("Location: details_reservation.php?id=" . $reservation_id);
                exit();
            } else {
                $_SESSION['error_message'] = "Une erreur est survenue lors de la modification de la réservation.";
            }
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Erreur de base de données: " . $e->getMessage();
        }
    }
}

// Récupération des détails de la réservation
try {
    $query = "SELECT * FROM reservations WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $reservation_id);
    $stmt->execute();
    
    if ($stmt->rowCount() === 0) {
        $_SESSION['error_message'] = "Réservation non trouvée.";
        header("Location: reservations.php");
        exit();
    }
    
    $reservation = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $_SESSION['error_message'] = "Erreur lors de la récupération des détails de la réservation: " . $e->getMessage();
    header("Location: reservations.php");
    exit();
}

// Fonction pour obtenir la classe CSS en fonction du statut
function getStatusClass($statut) {
    switch ($statut) {
        case 'confirmee':
            return 'success';
        case 'en_attente':
            return 'warning';
        case 'annulee':
            return 'danger';
        default:
            return 'secondary';
    }
}

// Fonction pour traduire le statut en français
function getStatusLabel($statut) {
    switch ($statut) {
        case 'confirmee':
            return 'Confirmée';
        case 'en_attente':
            return 'En attente';
        case 'annulee':
            return 'Annulée';
        default:
            return 'Inconnu';
    }
}

// Heures disponibles pour les réservations (pour le formulaire de modification)
$heures_disponibles = [
    '11:30', '12:00', '12:30', '13:00', '13:30', 
    '19:00', '19:30', '20:00', '20:30', '21:00', '21:30'
];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détails de la réservation - GuindoFood Admin</title>
    <link rel="stylesheet" href="/fin/assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 100vh;
            background-color: #343a40;
            color: white;
        }
        .sidebar a {
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            padding: 10px 15px;
            display: block;
        }
        .sidebar a:hover {
            color: white;
            background-color: rgba(255, 255, 255, 0.1);
        }
        .sidebar a.active {
            background-color: #007bff;
            color: white;
        }
        .content {
            padding: 20px;
        }
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            color: white;
            font-size: 0.8rem;
            font-weight: bold;
        }
        
        /* Styles pour l'impression et le reçu de confirmation */
        .print-only {
            display: none;
        }
        
        @media print {
            /* Règles générales pour l'impression sur une seule page */
            @page {
                size: A4;
                margin: 0.5cm;
            }
            
            /* Éléments à masquer */
            .sidebar, .reservation-actions, .btn, .modal, .btn-close,
            .no-print, nav, footer, .alert {
                display: none !important;
            }
            
            /* Styles de base */
            body {
                font-size: 10pt;
                color: #000;
                background: #fff;
                font-family: Arial, sans-serif;
                line-height: 1.3;
                margin: 0;
                padding: 0;
            }
            
            /* Mise en page optimisée pour une seule page */
            .container-fluid, .row, .content {
                width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
                display: block !important;
            }
            
            .col-md-10, .col-md-6 {
                width: 100% !important;
                flex: none !important;
                max-width: 100% !important;
                padding: 0 !important;
                float: none !important;
            }
            
            /* Ajustement des détails de réservation */
            .reservation-details {
                page-break-inside: avoid;
                margin-bottom: 10px;
                border: 1px solid #ddd;
                padding: 10px;
                border-radius: 5px;
                box-shadow: none;
            }
            
            /* Réduire l'espacement entre les lignes */
            .detail-row {
                margin-bottom: 5px;
                display: flex;
                border-bottom: 1px dotted #eee;
                padding-bottom: 3px;
            }
            
            .detail-label {
                font-weight: bold;
                width: 150px;
                font-size: 9pt;
            }
            
            .detail-value {
                font-size: 9pt;
            }
            
            /* Styles spécifiques pour le reçu de confirmation - optimisés pour une seule page */
            .print-header {
                text-align: center;
                margin-bottom: 15px;
                display: block;
                padding: 10px;
                border-bottom: 1px solid #333;
            }
            
            .print-header h1 {
                font-size: 16pt;
                margin: 0 0 2px 0;
                color: #333;
            }
            
            .print-header h2 {
                font-size: 12pt;
                margin: 0 0 5px 0;
                color: #555;
            }
            
            .print-header p {
                font-size: 8pt;
                color: #666;
                margin: 2px 0;
            }
            
            .confirmation-stamp {
                margin: 10px auto;
                text-align: right;
                position: absolute;
                top: 10px;
                right: 10px;
            }
            
            .stamp {
                display: inline-block;
                padding: 5px 15px;
                border: 1px solid #333;
                border-radius: 5px;
                font-size: 10pt;
                font-weight: bold;
                transform: rotate(-5deg);
                opacity: 0.8;
                color: white;
            }
            
            .stamp.success {
                background-color: #28a745;
                border-color: #1e7e34;
            }
            
            .stamp.warning {
                background-color: #ffc107;
                border-color: #d39e00;
                color: #333;
            }
            
            .stamp.danger {
                background-color: #dc3545;
                border-color: #bd2130;
            }
            
            .print-footer {
                text-align: center;
                font-size: 8pt;
                color: #666;
                margin-top: 10px;
                border-top: 1px solid #333;
                padding-top: 5px;
                display: block;
            }
            
            .contact-info {
                margin: 5px 0;
                font-size: 7pt;
            }
            
            .qr-code-placeholder {
                margin: 15px auto;
                text-align: center;
                width: 100%;
                clear: both;
            }
            
            .text-center {
                text-align: center;
            }
            
            .qr-code-container {
                display: flex;
                justify-content: center;
                align-items: center;
                margin: 10px auto;
            }
            
            .qr-code {
                display: block;
                width: 120px;
                height: 120px;
                background-color: #fff;
            }
            
            @media print {
                .qr-code-placeholder {
                    margin: 10px auto;
                }
                
                .qr-code {
                    width: 100px;
                    height: 100px;
                }
            }
            
            /* Éléments visibles uniquement à l'impression */
            .print-only {
                display: block;
            }
        }
        .reservation-details {
            background-color: #fff;
            border-radius: 5px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            padding: 20px;
            margin-bottom: 20px;
        }
        .reservation-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        .detail-row {
            margin-bottom: 15px;
        }
        .detail-label {
            font-weight: bold;
            color: #6c757d;
        }
        .detail-value {
            font-size: 1.1rem;
        }
    </style>
</head>
<body>
    <!-- En-tête pour l'impression uniquement - Reçu de confirmation -->
    <div class="print-only print-header">
        <h1>GuindoFood</h1>
        <h2>Reçu de confirmation de réservation</h2>
        <p>Réservation #<?php echo $reservation['id']; ?> - <?php echo getStatusLabel($reservation['statut']); ?></p>
        <p>Document généré le <?php echo date('d/m/Y à H:i'); ?></p>
        <div class="confirmation-stamp">
            <div class="stamp <?php echo getStatusClass($reservation['statut']); ?>">
                <?php echo getStatusLabel($reservation['statut']); ?>
            </div>
        </div>
    </div>
    
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 sidebar p-0">
                <div class="d-flex flex-column">
                    <div class="p-3 text-center">
                        <h4>GuindoFood Admin</h4>
                    </div>
                    <a href="index.php">
                        <i class="fas fa-tachometer-alt me-2"></i> Tableau de bord
                    </a>
                    <a href="commandes.php">
                        <i class="fas fa-shopping-cart me-2"></i> Commandes
                    </a>
                    <a href="reservations.php" class="active">
                        <i class="fas fa-calendar-alt me-2"></i> Réservations
                    </a>    
                    <a href="plats.php">
                        <i class="fas fa-utensils me-2"></i> Plats
                    </a>
                    <a href="categories.php">
                        <i class="fas fa-list me-2"></i> Catégories
                    </a>
                    <a href="utilisateurs.php">
                        <i class="fas fa-users me-2"></i> Utilisateurs
                    </a>
                    <a href="logout.php" class="mt-auto">
                        <i class="fas fa-sign-out-alt me-2"></i> Déconnexion
                    </a>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-10 content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Détails de la réservation #<?php echo $reservation['id']; ?></h2>
                    <a href="reservations.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i> Retour à la liste
                    </a>
                </div>
                
                <?php if (isset($_SESSION['success_message'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo $_SESSION['success_message']; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php unset($_SESSION['success_message']); ?>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['error_message'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo $_SESSION['error_message']; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php unset($_SESSION['error_message']); ?>
                <?php endif; ?>
                
                <div class="row">
                    <!-- Informations de la réservation -->
                    <div class="col-md-6">
                        <div class="reservation-details">
                            <h4 class="mb-4">Informations de la réservation</h4>
                            
                            <div class="detail-row">
                                <div class="detail-label">Statut</div>
                                <div class="detail-value">
                                    <span class="badge bg-<?php echo getStatusClass($reservation['statut']); ?>">
                                        <?php echo getStatusLabel($reservation['statut']); ?>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="detail-row">
                                <div class="detail-label">Client</div>
                                <div class="detail-value"><?php echo htmlspecialchars($reservation['nom']); ?></div>
                            </div>
                            
                            <div class="detail-row">
                                <div class="detail-label">Email</div>
                                <div class="detail-value"><?php echo htmlspecialchars($reservation['email']); ?></div>
                            </div>
                            
                            <div class="detail-row">
                                <div class="detail-label">Téléphone</div>
                                <div class="detail-value"><?php echo htmlspecialchars($reservation['telephone']); ?></div>
                            </div>
                            
                            <div class="detail-row">
                                <div class="detail-label">Date de réservation</div>
                                <div class="detail-value"><?php echo date('d/m/Y', strtotime($reservation['date_reservation'])); ?></div>
                            </div>
                            
                            <div class="detail-row">
                                <div class="detail-label">Heure</div>
                                <div class="detail-value"><?php echo $reservation['heure_reservation']; ?></div>
                            </div>
                            
                            <div class="detail-row">
                                <div class="detail-label">Nombre de personnes</div>
                                <div class="detail-value"><?php echo $reservation['nombre_personnes']; ?> <?php echo $reservation['nombre_personnes'] > 1 ? 'personnes' : 'personne'; ?></div>
                            </div>
                            
                            <?php if (!empty($reservation['message'])): ?>
                            <div class="detail-row">
                                <div class="detail-label">Message</div>
                                <div class="detail-value"><?php echo nl2br(htmlspecialchars($reservation['message'])); ?></div>
                            </div>
                            <?php endif; ?>
                            
                            <div class="detail-row">
                                <div class="detail-label">Date de création</div>
                                <div class="detail-value"><?php echo date('d/m/Y H:i', strtotime($reservation['date_creation'])); ?></div>
                            </div>
                            
                            <div class="detail-row">
                                <div class="detail-label">Dernière modification</div>
                                <div class="detail-value"><?php echo date('d/m/Y H:i', strtotime($reservation['date_modification'])); ?></div>
                            </div>
                            
                            <!-- Actions -->
                            <div class="reservation-actions">
                                <?php if ($reservation['statut'] === 'en_attente'): ?>
                                <form method="post" class="d-inline">
                                    <input type="hidden" name="action" value="confirmer">
                                    <button type="submit" class="btn btn-success" >
                                        <i class="fas fa-check me-2"></i> Confirmer
                                    </button>
                                </form>
                                <?php endif; ?>
                                
                                <?php if ($reservation['statut'] !== 'annulee'): ?>
                                <form method="post" class="d-inline">
                                    <input type="hidden" name="action" value="annuler">
                                    <button type="submit" class="btn btn-warning">
                                        <i class="fas fa-times me-2"></i> Annuler
                                    </button>
                                </form>
                                <?php endif; ?>
                                
                                <form method="post" class="d-inline">
                                    <input type="hidden" name="action" value="supprimer">
                                    <button type="submit" class="btn btn-danger">
                                        <i class="fas fa-trash me-2"></i> Supprimer
                                    </button>
                                </form>
                                
                                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#editModal">
                                    <i class="fas fa-edit me-2"></i> Modifier
                                </button>
                                
                                <button type="button" class="btn btn-info" id="printReservation">
                                    <i class="fas fa-print me-2"></i> Imprimer
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Informations complémentaires -->
                    <div class="col-md-6">
                        <div class="reservation-details no-print">
                            <h4 class="mb-4">Actions rapides</h4>
                            
                            <div class="mb-3">
                                <h5>Envoyer un email au client</h5>
                                <a href="mailto:<?php echo htmlspecialchars($reservation['email']); ?>" class="btn btn-outline-primary">
                                    <i class="fas fa-envelope me-2"></i> Contacter par email
                                </a>
                            </div>
                            
                            <div class="mb-3">
                                <h5>Appeler le client</h5>
                                <a href="tel:<?php echo htmlspecialchars($reservation['telephone']); ?>" class="btn btn-outline-primary">
                                    <i class="fas fa-phone me-2"></i> Appeler
                                </a>
                            </div>
                            
                            <div class="mb-3">
                                <h5>Imprimer la réservation</h5>
                                <button onclick="window.print()" class="btn btn-outline-primary">
                                    <i class="fas fa-print me-2"></i> Imprimer
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal de modification -->
    <div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editModalLabel">Modifier la réservation #<?php echo $reservation['id']; ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="post">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="modifier">
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="nom" class="form-label">Nom complet</label>
                                <input type="text" class="form-control" id="nom" name="nom" value="<?php echo htmlspecialchars($reservation['nom']); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($reservation['email']); ?>" required>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="telephone" class="form-label">Téléphone</label>
                                <input type="tel" class="form-control" id="telephone" name="telephone" value="<?php echo htmlspecialchars($reservation['telephone']); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="statut" class="form-label">Statut</label>
                                <select class="form-select" id="statut" name="statut" required>
                                    <option value="en_attente" <?php echo $reservation['statut'] === 'en_attente' ? 'selected' : ''; ?>>En attente</option>
                                    <option value="confirmee" <?php echo $reservation['statut'] === 'confirmee' ? 'selected' : ''; ?>>Confirmée</option>
                                    <option value="annulee" <?php echo $reservation['statut'] === 'annulee' ? 'selected' : ''; ?>>Annulée</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="date_reservation" class="form-label">Date de réservation</label>
                                <input type="date" class="form-control" id="date_reservation" name="date_reservation" value="<?php echo $reservation['date_reservation']; ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="heure_reservation" class="form-label">Heure</label>
                                <select class="form-select" id="heure_reservation" name="heure_reservation" required>
                                    <?php foreach ($heures_disponibles as $heure): ?>
                                        <option value="<?php echo $heure; ?>" <?php echo $reservation['heure_reservation'] === $heure ? 'selected' : ''; ?>><?php echo $heure; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="nombre_personnes" class="form-label">Nombre de personnes</label>
                            <select class="form-select" id="nombre_personnes" name="nombre_personnes" required>
                                <?php for ($i = 1; $i <= 10; $i++): ?>
                                    <option value="<?php echo $i; ?>" <?php echo $reservation['nombre_personnes'] == $i ? 'selected' : ''; ?>>
                                        <?php echo $i; ?> <?php echo $i > 1 ? 'personnes' : 'personne'; ?>
                                    </option>
                                <?php endfor; ?>
                                <option value="11" <?php echo $reservation['nombre_personnes'] >= 11 ? 'selected' : ''; ?>>Plus de 10 personnes</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="message" class="form-label">Message</label>
                            <textarea class="form-control" id="message" name="message" rows="3"><?php echo htmlspecialchars($reservation['message']); ?></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Pied de page pour l'impression uniquement - Reçu de confirmation -->
    <div class="print-only print-footer">
        <p>Nous vous remercions pour votre réservation chez GuindoFood.</p>
        <p>Veuillez présenter ce reçu lors de votre arrivée au restaurant.</p>
        <div class="contact-info">
            <p>GuindoFood - 123 Avenue de la Gastronomie, 75001 Paris</p>
            <p>Tél: 01 23 45 67 89 - Email: contact@guindofood.com</p>
        </div>
        <div class="qr-code-placeholder">
            <p class="text-center">Réservation #<?php echo $reservation['id']; ?></p>
            <div class="qr-code-container">
                <canvas id="qrcode" class="qr-code"></canvas>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/qrcode@1.5.1/build/qrcode.min.js"></script>
    <script>
        // Génération du QR Code
        document.addEventListener('DOMContentLoaded', function() {
            // Préparer les données pour le QR code
            var reservationData = {
                id: '<?php echo $reservation["id"]; ?>',
                nom: '<?php echo addslashes(htmlspecialchars($reservation["nom"])); ?>',
                date: '<?php echo date("d/m/Y", strtotime($reservation["date_reservation"])); ?>',
                heure: '<?php echo $reservation["heure_reservation"]; ?>',
                personnes: '<?php echo $reservation["nombre_personnes"]; ?>',
                statut: '<?php echo getStatusLabel($reservation["statut"]); ?>'
            };
            
            // Convertir en JSON pour le QR code
            var qrData = JSON.stringify(reservationData);
            
            // Générer le QR code
            var qrContainer = document.getElementById('qrcode');
            if (qrContainer) {
                QRCode.toCanvas(qrContainer, qrData, {
                    width: 100,
                    margin: 1,
                    color: {
                        dark: '#000000',
                        light: '#ffffff'
                    }
                }, function(error) {
                    if (error) console.error(error);
                });
            }
        });
        
        // Gestion du bouton d'impression
        document.getElementById('printReservation').addEventListener('click', function() {
            window.print();
        });
    </script>
</body>
</html>
