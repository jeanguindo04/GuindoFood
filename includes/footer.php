    <footer class="footer">
        <div class="footer-content">
            <div class="footer-section">
                <h3>Liens Rapides</h3>
                <a href="index.php">Accueil</a>
                <a href="menu.php">Menu</a>
                <a href="contact.php">Contact</a>
                <a href="privacy.php">Politique de confidentialité</a>
            </div>
            
            <div class="footer-section">
                <h3>Suivez-nous</h3>
                <div class="social-links">
                    <a href="#" target="_blank" rel="noopener">
                        <i class="fab fa-facebook"></i>
                    </a>
                    <a href="#" target="_blank" rel="noopener">
                        <i class="fab fa-instagram"></i>
                    </a>
                    <a href="#" target="_blank" rel="noopener">
                        <i class="fab fa-twitter"></i>
                    </a>
                </div>
            </div>
            
            <div class="footer-section">
                <h3>Contact</h3>
                <p><i class="fas fa-phone"></i> +225 0702444649</p>
                <p><i class="fas fa-envelope"></i> guindofood@gmail.com</p>
                <p><i class="fas fa-map-marker-alt"></i> Rue T107,206, Abidjan</p>
            </div>
        </div>
        
        <div class="footer-bottom">
            <p>&copy; <?php echo date('Y'); ?> GuindoFood - Tous droits réservés</p>
        </div>
    </footer>
    
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        // Gestion du menu utilisateur
        const userMenu = document.querySelector('.user-menu');
        if (userMenu) {
            const userMenuBtn = userMenu.querySelector('.user-menu-btn');
            
            userMenuBtn.addEventListener('click', () => {
                userMenu.classList.toggle('active');
            });
            
            // Fermer le menu si on clique en dehors
            document.addEventListener('click', (e) => {
                if (!userMenu.contains(e.target)) {
                    userMenu.classList.remove('active');
                }
            });
        }
    });
    </script>
</body>
</html>
