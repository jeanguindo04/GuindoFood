<?php
$page_title = "Contact - GuindoFood";
require_once 'includes/header.php';
?>

<main class="contact-page">
    <section class="contact-hero">
        <h1>Contactez-nous</h1>
        <p>Nous sommes à votre écoute</p>
    </section>

    <div class="contact-container">
        <section class="contact-info">
            <div class="info-card">
                <i class="fas fa-map-marker-alt"></i>
                <h3>Notre adresse</h3>
                <p> <a href="https://www.google.com/maps/place/Rue+T107,+206,+Abidjan">Rue T107,206, Abidjan</a></p>
            </div>
            
            <div class="info-card">
                <i class="fas fa-phone"></i>
                <h3>Téléphone</h3>
                <p><a href="tel:+2250702444649">+225 0702444649</a></p>
            </div>
            
            <div class="info-card">
                <i class="fas fa-envelope"></i>
                <h3>Email</h3>
                <p><a href="mailto:guindofood@gmail.com">guindofood@gmail.com</a></p>
            </div>

            <div class="social-links">
                <a href="#" class="social-icon"><i class="fab fa-facebook-f"></i></a>
                <a href="#" class="social-icon"><i class="fab fa-instagram"></i></a>
                <a href="#" class="social-icon"><i class="fab fa-twitter"></i></a>
            </div>
        </section>

        <section class="contact-form">
            <form id="contactForm" action="includes/process-contact.php" method="POST">
                <div class="form-group">
                    <label for="name">Nom</label>
                    <input type="text" id="name" name="name" required>
                </div>
                
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required>
                </div>
                
                <div class="form-group">
                    <label for="message">Message</label>
                    <textarea id="message" name="message" rows="5" required></textarea>
                </div>
                
                <button type="submit" class="btn-primary">Envoyer</button>
            </form>
        </section>
    </div>

    <section class="map-section">
        <div id="map" style="width: 100%; height: 400px;"></div>
    </section>
</main>

<script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyD9Z9Z9Z9Z9Z9Z9Z9Z9Z9Z9Z9Z9Z9Z9Z9"></script>
<script>
function initMap() {
    const restaurantLocation = { lat:   5.3697, lng: -4.0351 }; // Abidjan coordinates
    const map = new google.maps.Map(document.getElementById('map'), {
        zoom: 15,
        center: restaurantLocation,
    });
    const marker = new google.maps.Marker({
        position: restaurantLocation,
        map: map,
        title: 'GuindoFood'
    });
}
window.onload = initMap;
</script>

<?php require_once 'includes/footer.php'; ?>
